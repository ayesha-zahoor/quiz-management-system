<?php
namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentPracticeQuiz;
use App\Models\StudentPracticeQuestion;
use App\Models\StudentPracticeOption;
use App\Services\AI\QuizGenerationService;
use App\Services\AI\QuizValidationService;
use App\Services\AI\DocumentProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class StudentPracticeController extends Controller
{
    public function index(Request $request)
    {
        $quizzes = StudentPracticeQuiz::where('student_id', $request->user()->id)
            ->withCount(['questions', 'attempts'])
            ->with(['attempts' => function ($query) {
                $query->latest()->limit(1);
            }])
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => $quizzes
        ]);
    }

    public function generate(
        Request $request,
        QuizGenerationService $generator,
        QuizValidationService $validator,
        DocumentProcessingService $documentProcessor
    ) {
        $validated = $request->validate([
            'source_type' => ['required', Rule::in(['topic', 'text', 'file'])],
            'topic' => ['nullable', 'string', 'max:255'],
            'source_text' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf,docx,pptx,txt', 'max:10240'],
            'question_count' => ['required', 'integer', Rule::in([5, 10, 15])],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'language' => ['nullable', 'string', 'max:50'],
        ]);

        $user = $request->user();
        $file = $request->file('file');
        $sourceText = '';
        $sourceFileName = null;
        $sourceFilePath = null;

        if ($validated['source_type'] === 'topic') {
            $sourceText = trim($validated['topic'] ?? '');

            if ($sourceText === '') {
                return response()->json([
                    'status' => false,
                    'message' => 'Please enter a topic.'
                ], 422);
            }

            $title = $sourceText;
        } elseif ($validated['source_type'] === 'text') {
            $sourceText = trim($validated['source_text'] ?? '');

            if ($sourceText === '') {
                return response()->json([
                    'status' => false,
                    'message' => 'Please enter study material.'
                ], 422);
            }

            $title = 'Practice: ' . mb_substr($sourceText, 0, 60);
        } else {
            if (!$file) {
                return response()->json([
                    'status' => false,
                    'message' => 'Please upload a document.'
                ], 422);
            }

            $sourceFileName = $file->getClientOriginalName();
            $sourceFilePath = $file->store(
                'student-practice/' . $user->id,
                'local'
            );

            try {
                $sourceText = $documentProcessor->extractText(
                    $file->getRealPath()
                );
            } catch (Throwable $e) {
                Storage::disk('local')->delete($sourceFilePath);

                return response()->json([
                    'status' => false,
                    'message' => 'Unable to read the uploaded document.'
                ], 422);
            }

            $title = 'Practice: ' . pathinfo(
                $sourceFileName,
                PATHINFO_FILENAME
            );
        }

        $sourceText = trim($sourceText);

        if (mb_strlen($sourceText) < 20) {
            if ($sourceFilePath) {
                Storage::disk('local')->delete($sourceFilePath);
            }

            return response()->json([
                'status' => false,
                'message' => 'Please provide more study material. At least 20 characters are required.'
            ], 422);
        }

        if (mb_strlen($sourceText) > 30000) {
            if ($sourceFilePath) {
                Storage::disk('local')->delete($sourceFilePath);
            }

            return response()->json([
                'status' => false,
                'message' => 'Your study material is too long. Please keep it under 30,000 characters.'
            ], 422);
        }

        $quiz = StudentPracticeQuiz::create([
            'student_id' => $user->id,
            'institute_id' => $user->institute_id,
            'title' => $title,
            'source_type' => $validated['source_type'],
            'source_file_name' => $sourceFileName,
            'source_file_path' => $sourceFilePath,
            'source_text' => $sourceText,
            'difficulty' => $validated['difficulty'],
            'language' => $validated['language'] ?? 'English',
            'question_count' => $validated['question_count'],
            'status' => 'processing',
        ]);

        try {
            $generated = $generator->generateMcqQuiz(
                $sourceText,
                (int) $validated['question_count'],
                $validated['difficulty'],
                $validated['language'] ?? 'English'
            );

            $generated = $validator->validate(
                $generated,
                (int) $validated['question_count']
            );

            DB::transaction(function () use ($quiz, $generated) {
                $totalMarks = 0;

                foreach ($generated['questions'] as $index => $questionData) {
                    $question = StudentPracticeQuestion::create([
                        'practice_quiz_id' => $quiz->id,
                        'question_text' => $questionData['question'],
                        'explanation' => $questionData['explanation'],
                        'marks' => $questionData['marks'],
                        'sort_order' => $index + 1,
                    ]);

                    foreach ($questionData['options'] as $optionIndex => $optionData) {
                        StudentPracticeOption::create([
                            'practice_question_id' => $question->id,
                            'option_text' => $optionData['text'],
                            'is_correct' => $optionData['is_correct'],
                            'sort_order' => $optionIndex + 1,
                        ]);
                    }

                    $totalMarks += $questionData['marks'];
                }

                $quiz->update([
                    'total_marks' => $totalMarks,
                    'status' => 'ready',
                    'error_message' => null,
                ]);
            });

            return response()->json([
                'status' => true,
                'message' => 'Your practice quiz has been generated.',
                'data' => $quiz->fresh()
            ], 201);

        } catch (Throwable $e) {
            $quiz->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Quiz generation failed. Please try again.',
                'quiz_id' => $quiz->id
            ], 422);
        }
    }

    public function show(Request $request, StudentPracticeQuiz $practiceQuiz)
    {
        if ($practiceQuiz->student_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.'
            ], 403);
        }

       return response()->json([
    'status' => true,
    'data' => [
        'id' => $practiceQuiz->id,
        'title' => $practiceQuiz->title,
        'questions' => $practiceQuiz->questions()
            ->with('options')
            ->get()
            ->map(function ($question) {
                return [
                    'id' => $question->id,
                    'question_text' => $question->question_text,
                    'marks' => $question->marks,
                    'options' => $question->options->map(function ($option) {
                        return [
                            'id' => $option->id,
                            'option_text' => $option->option_text,
                        ];
                    }),
                ];
            }),
    ]
]);
    }
    public function history(Request $request)
{ 
    $quizzes = StudentPracticeQuiz::where('student_id', $request->user()->id)
        ->where('status', 'ready')
        ->withCount('questions')
        ->with(['attempts' => fn ($q) => $q->where('status', 'completed')->latest()])
        ->latest()
        ->get();
        

    return response()->json(['status' => true, 'data' => $quizzes]);
}
public function destroy(Request $request, StudentPracticeQuiz $practiceQuiz)
{
    if ($practiceQuiz->student_id !== $request->user()->id) {
        return response()->json(['status' => false, 'message' => 'Unauthorized.'], 403);
    }

    DB::transaction(function () use ($practiceQuiz) {
        $practiceQuiz->delete();
    });

    if ($practiceQuiz->source_file_path) {
        Storage::disk('local')->delete($practiceQuiz->source_file_path);
    }

    return response()->json(['status' => true, 'message' => 'Practice quiz removed.']);
}
}
