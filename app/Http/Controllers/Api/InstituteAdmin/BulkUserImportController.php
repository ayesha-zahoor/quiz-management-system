<?php
namespace App\Http\Controllers\Api\InstituteAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Illuminate\Support\Facades\Schema;

class BulkUserImportController extends Controller
{
    public function downloadStudentTemplate(Request $request)
{
    $classes = SchoolClass::where('institute_id', $request->user()->institute_id)
        ->orderBy('class_name')
        ->get(['class_name', 'group']);

    $first = $classes->first();

    return $this->downloadTemplate(
        ['name', 'email', 'student_roll_no', 'class_name', 'group'],
        'students_import_template.xlsx',
        [[
            'Sample Student',
            'sample.student@example.com',
            '1',
            $first->class_name ?? 'Prep,One,..',
            $first->group ?? '(primary,elementary,secondary,higher-secondary)',
        ]],
        [[
            'title'   => 'Valid Classes',
            'headers' => ['class_name', 'group'],
            'rows'    => $classes->map(fn ($c) => [$c->class_name, $c->group])->all(),
        ]]
    );
}

public function downloadTeacherTemplate(Request $request)
{
    $instituteId = $request->user()->institute_id;

    $classes = SchoolClass::where('institute_id', $instituteId)
        ->orderBy('class_name')
        ->get(['id', 'class_name', 'group']);

    $subjectsQuery = DB::table('subjects');

    if (Schema::hasColumn('subjects', 'institute_id')) {
        $subjectsQuery->where('institute_id', $instituteId);
    }

    $subjects = $subjectsQuery->orderBy('id')->get();

    $subjectLabel = fn ($s) => $s->subject_name ?? $s->name ?? 'Subject';

    return $this->downloadTemplate(
        ['name', 'email', 'class_id', 'subject_id'],
        'teachers_import_template.xlsx',
        [[
            'Sample Teacher',
            'sample.teacher@example.com',
            $classes->first()->id ?? 1,
            $subjects->first()->id ?? 1,
        ]],
        [
            [
                'title'   => 'Valid Classes',
                'headers' => ['class_id', 'class_name', 'group'],
                'rows'    => $classes->map(fn ($c) => [$c->id, $c->class_name, $c->group])->all(),
            ],
            [
                'title'   => 'Valid Subjects',
                'headers' => ['subject_id', 'subject_name'],
                'rows'    => $subjects->map(fn ($s) => [$s->id, $subjectLabel($s)])->all(),
            ],
        ]
    );
}

private function downloadTemplate(
    array $columns,
    string $filename,
    array $sampleRows = [],
    array $referenceSheets = []
) {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Import');

    foreach ($columns as $index => $column) {
        $letter = Coordinate::stringFromColumnIndex($index + 1);
        $sheet->setCellValue($letter . '1', $column);
        // Text format keeps leading zeros (e.g. roll no. 0012)
        $sheet->getStyle("{$letter}2:{$letter}1000")
            ->getNumberFormat()->setFormatCode('@');
        $sheet->getColumnDimension($letter)->setAutoSize(true);
    }

    foreach ($sampleRows as $r => $row) {
        foreach (array_values($row) as $c => $value) {
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($c + 1) . ($r + 2),
                (string) $value,
                \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
            );
        }
    }

    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));

    $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
    $sheet->getStyle("A1:{$lastColumn}1")->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FFDDEBF7');

    if ($sampleRows) {
        $lastSample = count($sampleRows) + 1;
        $sheet->getStyle("A2:{$lastColumn}{$lastSample}")->getFont()
            ->setItalic(true)->getColor()->setARGB('FF808080');
    }

    foreach ($referenceSheets as $def) {
        $ref = $spreadsheet->createSheet();
        $ref->setTitle($def['title']);
        $ref->fromArray($def['headers'], null, 'A1');

        if (!empty($def['rows'])) {
            $ref->fromArray($def['rows'], null, 'A2');
        }

        $refLast = Coordinate::stringFromColumnIndex(count($def['headers']));
        $ref->getStyle("A1:{$refLast}1")->getFont()->setBold(true);

        foreach (range(1, count($def['headers'])) as $i) {
            $ref->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
    }

    $spreadsheet->setActiveSheetIndex(0);

    $tempPath = tempnam(sys_get_temp_dir(), 'tpl_');
    (new Xlsx($spreadsheet))->save($tempPath);
    $spreadsheet->disconnectWorksheets();

    if (ob_get_level() > 0) {
        ob_clean();
    }

    return response()->download($tempPath, $filename, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ])->deleteFileAfterSend(true);
}
    public function importStudents(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $admin = $request->user();
        $file = $request->file('file');

        $importId = DB::table('bulk_user_imports')->insertGetId([
            'institute_id' => $admin->institute_id,
            'imported_by' => $admin->id,
            'user_type' => 'student',
            'file_name' => $file->getClientOriginalName(),
            'total_records' => 0,
            'successful_records' => 0,
            'failed_records' => 0,
            'status' => 'processing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $successful = 0;
        $failed = 0;
        $seenEmails = [];
        $seenRollNumbers = [];
        $credentials = [];

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $rows = $spreadsheet->getSheet(0)->toArray(null, true, true, false);
            $spreadsheet->disconnectWorksheets();

            if (count($rows) < 2) {
                throw new \RuntimeException('The Excel file contains no student records.');
            }

            $headers = array_map(
                fn ($header) => strtolower(trim((string) $header)),
                $rows[0]
            );

            $requiredHeaders = [
                'name',
                'email',
                'student_roll_no',
                'class_name',
                'group',
            ];

            if (array_diff($requiredHeaders, $headers)) {
                throw new \RuntimeException(
                    'Invalid template. Required columns: name, email, student_roll_no, class_name, group.'
                );
            }

            $role = Role::where('role_name', 'student')->firstOrFail();

            foreach (array_slice($rows, 1, null, true) as $index => $row) {
                $rowData = [];

                foreach ($headers as $columnIndex => $header) {
                    if ($header !== '') {
                        $rowData[$header] = trim((string) ($row[$columnIndex] ?? ''));
                    }
                }

                if (empty(array_filter($rowData, fn ($value) => $value !== ''))) {
                    continue;
                }

                $email = strtolower($rowData['email'] ?? '');
                if ($email === 'sample.student@example.com') {
    continue;
}
                $rollNo = $rowData['student_roll_no'] ?? '';

                try {
                    foreach (['name', 'email', 'class_name', 'group'] as $required) {
                        if (empty($rowData[$required])) {
                            throw new \RuntimeException("{$required} is required.");
                        }
                    }

                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new \RuntimeException('Invalid email address.');
                    }

                    if (isset($seenEmails[$email]) || User::where('email', $email)->exists()) {
                        throw new \RuntimeException('Email already exists.');
                    }

                    if ($rollNo !== '') {
                        if (
                            isset($seenRollNumbers[$rollNo]) ||
                            User::where('student_roll_no', $rollNo)->exists()
                        ) {
                            throw new \RuntimeException('Student roll number already exists.');
                        }
                    }

                    $class = SchoolClass::where('institute_id', $admin->institute_id)
                        ->where('class_name', $rowData['class_name'])
                        ->where('group', $rowData['group'])
                        ->first();

                    if (!$class) {
                        throw new \RuntimeException('Class name and group do not match an existing class in your institute.');
                    }

                    $temporaryPassword = Str::random(12);

                    DB::transaction(function () use (
                        $admin,
                        $role,
                        $rowData,
                        $email,
                        $rollNo,
                        $class,
                        $temporaryPassword
                    ) {
                        $student = User::create([
                            'name' => $rowData['name'],
                            'email' => $email,
                            'student_roll_no' => $rollNo !== '' ? $rollNo : null,
                            'password' => Hash::make($temporaryPassword),
                            'must_change_password' => true,
                            'role_id' => $role->id,
                            'institute_id' => $admin->institute_id,
                        ]);

                        $student->studentClasses()->sync([$class->id]);
                    });

                    $seenEmails[$email] = true;

                    if ($rollNo !== '') {
                        $seenRollNumbers[$rollNo] = true;
                    }

                    $credentials[] = [
                        $rowData['name'],
                        $email,
                        $temporaryPassword,
                        $rowData['class_name'],
                        $rowData['group'],
                    ];

                    $successful++;
                } catch (Throwable $e) {
                    $failed++;

                    DB::table('bulk_user_import_errors')->insert([
                        'bulk_user_import_id' => $importId,
                        'row_number' => $index + 1,
                        'email' => $email ?: null,
                        'row_data' => json_encode($rowData),
                        'error_message' => $e->getMessage(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

           
$credentialsPath = null;

if (count($credentials)) {
    $credentialSheet = new Spreadsheet();
    $sheet = $credentialSheet->getActiveSheet();

    $sheet->fromArray(
        ['Name', 'Email', 'Temporary Password', 'Class', 'Group'],
        null,
        'A1'
    );

    $sheet->fromArray($credentials, null, 'A2');

    foreach (range('A', 'E') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }

    $sheet->getStyle('A1:E1')->getFont()->setBold(true);

    $credentialsPath = "bulk-import-credentials/{$importId}_students.xlsx";

    Storage::disk('local')->makeDirectory('bulk-import-credentials');

    $fullPath = Storage::disk('local')->path($credentialsPath);

    $writer = new Xlsx($credentialSheet);
    $writer->save($fullPath);

    if (!file_exists($fullPath) || filesize($fullPath) === 0) {
        throw new \RuntimeException('Credentials Excel file could not be generated.');
    }

    $credentialSheet->disconnectWorksheets();
}


            $total = $successful + $failed;

            DB::table('bulk_user_imports')
                ->where('id', $importId)
                ->update([
                    'total_records' => $total,
                    'successful_records' => $successful,
                    'failed_records' => $failed,
                    'status' => $successful === 0
                        ? 'failed'
                        : ($failed > 0 ? 'partial' : 'completed'),
                    'credentials_file_path' => $credentialsPath,
                    'credentials_expires_at' => null,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'message' => 'Student import completed.',
                'total_records' => $total,
                'successful_records' => $successful,
                'failed_records' => $failed,
                'credentials_available' => $credentialsPath !== null,
                'credentials_download_url' => $credentialsPath
                    ? url("/api/bulk-import/{$importId}/credentials")
                    : null,
            ]);
        } catch (Throwable $e) {
            DB::table('bulk_user_imports')
                ->where('id', $importId)
                ->update([
                    'status' => 'failed',
                    'updated_at' => now(),
                ]);

            $errors = DB::table('bulk_user_import_errors')
    ->where('bulk_user_import_id', $importId)
    ->orderBy('row_number')
    ->limit(50)
    ->get(['row_number', 'email', 'error_message']);

return response()->json([
    'message' => $successful === 0
        ? 'No students were imported.'
        : ($failed > 0 ? 'Import completed with some errors.' : 'Student import completed.'),
    'total_records' => $total,
    'successful_records' => $successful,
    'failed_records' => $failed,
    'errors' => $errors,
    'credentials_available' => $credentialsPath !== null,
    'credentials_download_url' => $credentialsPath
        ? url("/api/bulk-import/{$importId}/credentials")
        : null,
], $successful === 0 ? 422 : 200);
        }
    }

    public function importTeachers(Request $request)
{
    $request->validate([
        'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
    ]);

    $admin = $request->user();
    $file = $request->file('file');

    $importId = DB::table('bulk_user_imports')->insertGetId([
        'institute_id' => $admin->institute_id,
        'imported_by' => $admin->id,
        'user_type' => 'teacher',
        'file_name' => $file->getClientOriginalName(),
        'total_records' => 0,
        'successful_records' => 0,
        'failed_records' => 0,
        'status' => 'processing',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $successful = 0;
    $failed = 0;
    $createdTeachers = [];
    $credentials = [];

    try {
        $spreadsheet = IOFactory::load($file->getRealPath());
                    $rows = $spreadsheet->getSheet(0)->toArray(null, true, true, false);

        $spreadsheet->disconnectWorksheets();

        if (count($rows) < 2) {
            throw new \RuntimeException('The Excel file contains no teacher records.');
        }

        $headers = array_map(
            fn ($header) => strtolower(trim((string) $header)),
            $rows[0]
        );

        $requiredHeaders = ['name', 'email', 'class_id', 'subject_id'];

        if (array_diff($requiredHeaders, $headers)) {
            throw new \RuntimeException(
                'Invalid template. Required columns: name, email, class_id, subject_id.'
            );
        }

        $role = Role::where('role_name', 'teacher')->firstOrFail();

        foreach (array_slice($rows, 1, null, true) as $index => $row) {
            $rowData = [];

            foreach ($headers as $columnIndex => $header) {
                if ($header !== '') {
                    $rowData[$header] = trim((string) ($row[$columnIndex] ?? ''));
                }
            }

            if (empty(array_filter($rowData, fn ($value) => $value !== ''))) {
                continue;
            }

            $email = strtolower($rowData['email'] ?? '');
            if ($email === 'sample.teacher@example.com') {
    continue;
}

            try {
                foreach ($requiredHeaders as $required) {
                    if (($rowData[$required] ?? '') === '') {
                        throw new \RuntimeException("{$required} is required.");
                    }
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \RuntimeException('Invalid email address.');
                }

                if (
                    !ctype_digit($rowData['class_id']) ||
                    !ctype_digit($rowData['subject_id'])
                ) {
                    throw new \RuntimeException('Class ID and Subject ID must be numeric.');
                }

                $class = SchoolClass::where('institute_id', $admin->institute_id)
                    ->where('id', (int) $rowData['class_id'])
                    ->first();

                if (!$class) {
                    throw new \RuntimeException(
                        'Class ID does not belong to your institute.'
                    );
                }

                $subjectQuery = DB::table('subjects')
                    ->where('id', (int) $rowData['subject_id']);

                if (\Illuminate\Support\Facades\Schema::hasColumn('subjects', 'institute_id')) {
                    $subjectQuery->where('institute_id', $admin->institute_id);
                }

                if (!$subjectQuery->exists()) {
                    throw new \RuntimeException(
                        'Subject ID does not exist or does not belong to your institute.'
                    );
                }

                $isNewTeacher = !isset($createdTeachers[$email]);

                if ($isNewTeacher) {
                    if (User::where('email', $email)->exists()) {
                        throw new \RuntimeException('Email already exists.');
                    }
                } elseif ($createdTeachers[$email]['name'] !== $rowData['name']) {
                    throw new \RuntimeException(
                        'The same email must have the same teacher name in every row.'
                    );
                }

                $temporaryPassword = null;
                $existingTeacherId = $isNewTeacher
                    ? null
                    : $createdTeachers[$email]['id'];

                $teacherId = DB::transaction(function () use (
                    $admin,
                    $role,
                    $rowData,
                    $email,
                    $class,
                    $isNewTeacher,
                    $existingTeacherId,
                    &$temporaryPassword
                ) {
                    if ($isNewTeacher) {
                        $temporaryPassword = Str::random(12);

                        $teacher = User::create([
                            'name' => $rowData['name'],
                            'email' => $email,
                            'password' => Hash::make($temporaryPassword),
                            'must_change_password' => true,
                            'role_id' => $role->id,
                            'institute_id' => $admin->institute_id,
                        ]);
                    } else {
                        $teacher = User::findOrFail($existingTeacherId);
                    }

                    $assignmentExists = DB::table('class_teacher')
                        ->where('teacher_id', $teacher->id)
                        ->where('class_id', $class->id)
                        ->where('subject_id', (int) $rowData['subject_id'])
                        ->exists();

                    if ($assignmentExists) {
                        throw new \RuntimeException(
                            'Teacher is already assigned to this class and subject.'
                        );
                    }

                    DB::table('class_teacher')->insert([
                        'teacher_id' => $teacher->id,
                        'class_id' => $class->id,
                        'subject_id' => (int) $rowData['subject_id'],
                    ]);

                    return $teacher->id;
                });

                if ($isNewTeacher) {
                    $createdTeachers[$email] = [
                        'id' => $teacherId,
                        'name' => $rowData['name'],
                    ];

                    $credentials[] = [
                        $rowData['name'],
                        $email,
                        $temporaryPassword,
                    ];
                }

                $successful++;

            } catch (Throwable $e) {
                $failed++;

                DB::table('bulk_user_import_errors')->insert([
                    'bulk_user_import_id' => $importId,
                    'row_number' => $index + 1,
                    'email' => $email ?: null,
                    'row_data' => json_encode($rowData),
                    'error_message' => $e->getMessage(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $credentialsPath = null;

        if (count($credentials)) {
            $credentialSheet = new Spreadsheet();
            $sheet = $credentialSheet->getActiveSheet();

            $sheet->fromArray(
                ['Name', 'Email', 'Temporary Password'],
                null,
                'A1'
            );

            $sheet->fromArray($credentials, null, 'A2');

            foreach (range('A', 'C') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }

            $sheet->getStyle('A1:C1')->getFont()->setBold(true);

            $credentialsPath = "bulk-import-credentials/{$importId}_teachers.xlsx";

            Storage::disk('local')->makeDirectory('bulk-import-credentials');

            $fullPath = Storage::disk('local')->path($credentialsPath);

            $writer = new Xlsx($credentialSheet);
            $writer->save($fullPath);

            if (!file_exists($fullPath) || filesize($fullPath) === 0) {
                throw new \RuntimeException(
                    'Credentials Excel file could not be generated.'
                );
            }

            $credentialSheet->disconnectWorksheets();
        }

        $total = $successful + $failed;

        DB::table('bulk_user_imports')
            ->where('id', $importId)
            ->update([
                'total_records' => $total,
                'successful_records' => $successful,
                'failed_records' => $failed,
                'status' => $successful === 0
                    ? 'failed'
                    : ($failed > 0 ? 'partial' : 'completed'),
                'credentials_file_path' => $credentialsPath,
                'credentials_expires_at' => null,
                'updated_at' => now(),
            ]);

       $errors = DB::table('bulk_user_import_errors')
    ->where('bulk_user_import_id', $importId)
    ->orderBy('row_number')
    ->limit(50)
    ->get(['row_number', 'email', 'error_message']);

return response()->json([
    'message' => $successful === 0
        ? 'No teachers were imported.'
        : ($failed > 0 ? 'Import completed with some errors.' : 'Teacher import completed.'),
    'total_records' => $total,
    'successful_records' => $successful,
    'failed_records' => $failed,
    'errors' => $errors,
    'credentials_available' => $credentialsPath !== null,
    'credentials_download_url' => $credentialsPath
        ? url("/api/bulk-import/{$importId}/credentials")
        : null,
], $successful === 0 ? 422 : 200);

    } catch (Throwable $e) {
        DB::table('bulk_user_imports')
            ->where('id', $importId)
            ->update([
                'status' => 'failed',
                'updated_at' => now(),
            ]);

        return response()->json([
            'message' => $e->getMessage(),
        ], 422);
    }
}


public function downloadCredentials(Request $request, int $id)
{
    $import = DB::table('bulk_user_imports')
        ->where('id', $id)
        ->where('institute_id', $request->user()->institute_id)
        ->whereIn('user_type', ['student', 'teacher'])
        ->first();

    if (!$import || !$import->credentials_file_path) {
        return response()->json([
            'message' => 'Credentials file not found.'
        ], 404);
    }

    $filePath = Storage::disk('local')->path(
        $import->credentials_file_path
    );

    if (!file_exists($filePath)) {
        return response()->json([
            'message' => 'Credentials file is no longer available.'
        ], 404);
    }

    DB::table('bulk_user_imports')
        ->where('id', $id)
        ->update([
            'credentials_downloaded_at' => now(),
            'updated_at' => now(),
        ]);
        if (ob_get_level() > 0) {
    ob_clean();
}

    return response()->download(
        $filePath,
        "{$import->user_type}_credentials_{$id}.xlsx",
        [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]
    );
}




public function listCredentials(Request $request, string $userType)
{
    if (!in_array($userType, ['student', 'teacher'])) {
        return response()->json([
            'message' => 'Invalid user type.'
        ], 422);
    }

    $imports = DB::table('bulk_user_imports')
        ->where('institute_id', $request->user()->institute_id)
        ->where('user_type', $userType)
        ->whereNotNull('credentials_file_path')
        ->orderByDesc('id')
        ->get([
            'id',
            'file_name',
            'total_records',
            'successful_records',
            'failed_records',
            'created_at',
        ])
       ->map(function ($import) {
    $import->created_at = \Carbon\Carbon::parse(
        $import->created_at,
        'UTC'
    )->setTimezone('Asia/Karachi')->format('d M Y, h:i A');

    return $import;
});

    return response()->json([
        'imports' => $imports
    ]);
}


public function deleteCredentials(Request $request, int $id)
{
    $import = DB::table('bulk_user_imports')
        ->where('id', $id)
        ->where('institute_id', $request->user()->institute_id)
        ->whereIn('user_type', ['student', 'teacher'])
        ->first();

    if (!$import || !$import->credentials_file_path) {
        return response()->json([
            'message' => 'Credentials file not found.'
        ], 404);
    }

    Storage::disk('local')->delete($import->credentials_file_path);

    DB::table('bulk_user_imports')
        ->where('id', $id)
        ->update([
            'credentials_file_path' => null,
            'credentials_expires_at' => null,
            'updated_at' => now(),
        ]);

    return response()->json([
        'message' => 'Credentials file deleted successfully.'
    ]);
}

}