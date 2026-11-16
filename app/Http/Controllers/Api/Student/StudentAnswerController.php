<?php

namespace App\Http\Controllers\Api\Student;
use App\Models\QuizAttempt;
use App\Models\Question;
use App\Models\Option;
use App\Models\Quiz;
use App\Models\StudentAnswer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class StudentAnswerController extends Controller
{
    public function store(Request $request){
        $student = $request->user();
        // dd($student);
         $validated = $request->validate([
        'attempt_id' => 'required|integer|exists:quiz_attempts,id',
        'question_id' => 'required|integer|exists:questions,id',
        'selected_option_id' => 'required|integer|exists:options,id',
    ]);
    $quizAttempt = QuizAttempt::find($validated['attempt_id']);
     if($quizAttempt->student_id != $student->id){
        return response()->json([
            'status'=>false,
            'message'=>'you are not allowed to submit this attempt'
        ]);
     }
    $option = Option::find($validated['selected_option_id']);
    if($option->question_id != $validated['question_id']){
         return response()->json([
            'status'=>false,
            'message'=>'option is not selected correctly'
        ]);
    }
    $question = Question::find($validated['question_id']);
    if ($question->quiz_id != $quizAttempt->quiz_id) {
    return response()->json([
        'status' => false,
        'message' => 'This question does not belong to this quiz.'
    ], 422);
}
   if ($quizAttempt->status != 'in_progress'){
     return response()->json([
        'status' => false,
        'message' => 'You cannot submit an answer for this quiz attempt.'
    ], 422);
   }
    $alreadySelectedAnswer=StudentAnswer::where('attempt_id',$request->attempt_id)->where('question_id',$request->question_id)->first();
    if($alreadySelectedAnswer){
        $alreadySelectedAnswer->update([
        'selected_option_id'=>$validated['selected_option_id'],
        ]);
         $answer = $alreadySelectedAnswer;
    }
    else{
       $answer = StudentAnswer::create([
        'attempt_id'=>$validated['attempt_id'],
        'question_id'=>$validated['question_id'],
        'selected_option_id'=>$validated['selected_option_id'],
    ]);
    }
   
    return response()->json([
        'status'=>true,
        'message'=>'answer is submitted',
        'data'=>$answer
    ]);
    }
    
public function submit(Request $request)
{
    $student = $request->user();

    $validated = $request->validate([
        'attempt_id' => 'required|integer|exists:quiz_attempts,id',
    ]);

    $quizAttempt = QuizAttempt::where('id', $validated['attempt_id'])
        ->where('student_id', $student->id)
        ->first();

    if (!$quizAttempt) {
        return response()->json([
            'status' => false,
            'message' => 'Quiz attempt not found.',
        ], 404);
    }

    if ($quizAttempt->status !== 'in_progress') {
        return response()->json([
            'status' => false,
            'message' => 'This quiz has already been submitted.',
        ], 405);
    }

    $quiz = $quizAttempt->quiz;

    $questionIds = $quiz->questions()->pluck('questions.id');

    if ($questionIds->isEmpty()) {
        return response()->json([
            'status' => false,
            'message' => 'This quiz has no questions.',
        ], 422);
    }

    $answers = StudentAnswer::where('attempt_id', $quizAttempt->id)
        ->with(['option', 'question'])
        ->get()
        ->keyBy('question_id');

$unansweredIds = $questionIds->diff($answers->keys());

// Check whether the attempt has expired according to server time.
$timeLimit = (int) $quiz->time_limit_minutes;

$hasExpired = $timeLimit > 0
    && $quizAttempt->started_at
    && now()->greaterThanOrEqualTo(
        \Illuminate\Support\Carbon::parse($quizAttempt->started_at)
            ->addMinutes($timeLimit)
    );

// Manual submission is not allowed while unanswered questions remain.
if ($unansweredIds->isNotEmpty() && !$hasExpired) {
    return response()->json([
        'status' => false,
        'message' => 'You must answer all questions before submitting your quiz.',
        'unanswered_count' => $unansweredIds->count(),
    ], 422);
}

$score = 0;

foreach ($questionIds as $questionId) {
    $answer = $answers->get($questionId);

    // Unanswered questions receive zero marks after expiry.
    if (!$answer) {
        continue;
    }

    if (
        !$answer->option ||
        !$answer->question ||
        $answer->option->question_id != $questionId
    ) {
        return response()->json([
            'status' => false,
            'message' => 'An invalid answer was found. Please contact your teacher.',
        ], 422);
    }

    if ($answer->option->is_correct) {
        $score += $answer->question->marks_per_question;
    }
}


   
    $quizAttempt->update([
        'score' => $score,
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Quiz submitted successfully.',
        'data' => [
            'attempt_id' => $quizAttempt->id,
            'score' => $score,
            'total_marks' => $quiz->total_marks,
            'pass_marks' => $quiz->pass_marks,
            'percentage' => $quiz->total_marks > 0
                ? round(($score / $quiz->total_marks) * 100, 2)
                : 0,
            'result' => $score >= $quiz->pass_marks ? 'Passed' : 'Failed',
        ],
    ]);
}

    public function result(Request $request, Quiz $quiz)
{
    $student = $request->user();

    $quizAttempt = QuizAttempt::where('quiz_id', $quiz->id)
    ->where('student_id', $student->id)
    ->where('status', 'completed')
    ->orderBy('id')
    ->first();
    if (!$quizAttempt) {
        return response()->json([
            'status' => false,
            'message' => 'No completed attempt found for this quiz.'
        ], 404);
    }

    $questions = $quiz->questions()
        ->with('options')
        ->get();

    $answers = StudentAnswer::where('attempt_id', $quizAttempt->id)
        ->with('option')
        ->get()
        ->keyBy('question_id');

    $reviewQuestions = $questions->map(function ($question) use ($answers) {
        $answer = $answers->get($question->id);

        $selectedOptionId = $answer ? $answer->selected_option_id : null;

        $correctOption = $question->options->first(function ($option) {
            return (bool) $option->is_correct;
        });

        $selectedOption = $question->options->first(function ($option) use ($selectedOptionId) {
            return $selectedOptionId !== null &&
                (string) $option->id === (string) $selectedOptionId;
        });

        $isCorrect = $selectedOption &&
            $correctOption &&
            (string) $selectedOption->id === (string) $correctOption->id;

        return [
            'id' => $question->id,
            'question_text' => $question->question_text,
            'image_url' => $question->image_url,
            'marks_per_question' => $question->marks_per_question,
            'selected_option_id' => $selectedOptionId,
            'correct_option_id' => $correctOption?->id,
            'is_correct' => (bool) $isCorrect,
            'options' => $question->options->map(function ($option) use ($selectedOptionId, $correctOption) {
                return [
                    'id' => $option->id,
                    'option_text' => $option->option_text,
                    'image_url' => $option->image_url,
                    'is_correct' => $correctOption &&
                        (string) $option->id === (string) $correctOption->id,
                    'is_selected' => $selectedOptionId !== null &&
                        (string) $option->id === (string) $selectedOptionId,
                ];
            })->values(),
        ];
    });

    return response()->json([
        'status' => true,
        'data' => [
            'attempt_id' => $quizAttempt->id,
            'quiz_id' => $quiz->id,
            'quiz_title' => $quiz->title,
            'score' => $quizAttempt->score,
            'total_marks' => $quiz->total_marks,
            'pass_marks' => $quiz->pass_marks,
            'percentage' => $quiz->total_marks > 0
                ? round(($quizAttempt->score / $quiz->total_marks) * 100, 2)
                : 0,
            'result' => $quizAttempt->score >= $quiz->pass_marks
                ? 'Passed'
                : 'Failed',
            'questions' => $reviewQuestions,
        ],
    ]);
}

    
}
