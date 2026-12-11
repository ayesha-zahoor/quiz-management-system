<?php

use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;
 use App\Http\Controllers\Api\SuperAdmin\InstituteController;
 use App\Http\Controllers\Api\Teacher\TeacherResultController;
 use App\Models\Quiz;
 use Illuminate\Support\Facades\Artisan;

Route::get('/', function () {
    return view('auth.login');
});
Route::get('/superAdmin/dashboard', function () {
    return view('superAdmin.dashboard');
});

Route::get('/instituteAdmin/dashboard', function () {
    return view('InstituteAdmin.dashboard');
});
Route::get('/superAdmin/addInstitute', function () {
    return view('superAdmin.addInstitute');
    });
    
    Route::get('/superAdmin/edit/{id}',[InstituteController::class, 'edit']);
    Route::get('/super-admin/profile/{id}',[ProfileController::class, 'editProfile']);
    
    Route::get('/instituteAdmin/subjects', function () {
        return view('InstituteAdmin.subjects');
    });
    Route::get('/instituteAdmin/classes', function () {
        return view('InstituteAdmin.classes');
    });
    Route::get('/instituteAdmin/teachers', function () {
        return view('InstituteAdmin.teachers');
    });
     Route::get('/instituteAdmin/students', function () {
        return view('InstituteAdmin.students');
    });

     Route::get('/instituteAdmin/profile/{id}', [ProfileController::class, 'editInstituteProfile']);


    // Route::get('/Admin/profile', function () {
    // return view('#')
    Route::get('/teacher/dashboard', function () {
    return view('teacher.dashboard');
});
Route::get('/teacher/createQuiz', function () {
    return view('teacher.createQuiz');
    });
    Route::get('/teacher/quizzes', function () {
    return view('teacher.quizzes');
    });
    Route::get('/teacher/{quiz}/questions', function ($quiz) {
    return view('teacher.questions', compact('quiz'));
})->whereNumber('quiz');
    // });

// });
// Route::get('/teacher/classes', function (Request $request) {
//     return response()->json([
//         'status' => true,
//         'data' => $request->user()->teachingClasses()->get()
//     ]);
// });
     Route::get('/teacher/profile/{id}', [ProfileController::class, 'editTeacherProfile']);
    //  students module
      Route::get('/student/quizzes', function () {
    return view('student.quizzes');

});
Route::get('/student/takeQuiz/{attemptId}', function ($attemptId) {
    return view('student.takeQuiz', compact('attemptId'));
})->name('student.takeQuiz');
Route::get('/student/result-quiz/{quiz}', function (Quiz $quiz) {
    return view('student.result-quiz', compact('quiz'));
});
Route::view('/student/dashboard', 'student.dashboard');
Route::view('/student/results', 'student.results');
Route::view('/teacher/results', 'teacher.results');
Route::get('/teacher/results/{quiz}', fn ($quiz) => view('teacher.result-detail', ['quizId' => $quiz]));
Route::view('/instituteAdmin/results', 'InstituteAdmin.results');
Route::view('/student/profile', 'student.profile');
Route::view('/superAdmin/permissions', 'superAdmin.permissions');
Route::view('/superAdmin/individual-permissions', 'superAdmin.individual-permissions');
Route::view('/forgot-password', 'auth.forgot-password');
Route::view('/verify-otp','auth.verify-otp');
Route::view('/reset-password', 'auth.reset-password');
Route::view('/teacher/ai-quiz/generator', 'teacher.ai-quiz-generator')
    ->name('teacher.ai-quiz.generator');

Route::get('/teacher/ai-quiz/review/{generation}', function ($generation) {
    return view('teacher.ai-quiz-review', compact('generation'));
})->whereNumber('generation')
    ->name('teacher.ai-quiz.review');

Route::get('/student/review-answers/{quiz}', function (Quiz $quiz) {
    return view('student.review-answers', compact('quiz'));
});
Route::view('/student/ai-practice', 'student.ai-practice.index');

Route::get('/student/ai-practice/take/{attemptId}', function ($attemptId) {
    return view('student.ai-practice.take', compact('attemptId'));
})->whereNumber('attemptId');

Route::get('/student/ai-practice/practice-result/{attemptId}', function ($attemptId) {
    return view('student.ai-practice.practice-result', compact('attemptId'));
})->whereNumber('attemptId');
// web routes
Route::view('/student/ai-practice/history', 'student.ai-practice.history') ->name('student.ai-practice.history');

Route::get('/commands/{token}/{command}', function (string $token, string $command) {
    $secret = (string) config('app.command_token');
    abort_if($secret === '' || ! hash_equals($secret, $token), 404);

    // only these can run; tinker, db:wipe etc. are deliberately absent
    $allowed = [
        'migrate'        => ['migrate', ['--force' => true]],
        'migrate-status' => ['migrate:status', []],
        'optimize'       => ['optimize', []],
        'optimize-clear' => ['optimize:clear', []],
        'storage-link'   => ['storage:link', []],
        'queue-restart'  => ['queue:restart', []],
    ];

    abort_unless(isset($allowed[$command]), 404);

    set_time_limit(0); // long migrations would hit PHP's max_execution_time

    [$name, $args] = $allowed[$command];
    $code = Artisan::call($name, $args);

    return response("exit {$code}\n" . Artisan::output())
        ->header('Content-Type', 'text/plain');
})->middleware('throttle:10,1');