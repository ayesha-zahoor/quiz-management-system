<?php
namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentPracticeAttempt;
use App\Models\StudentPracticeAnswer;
use App\Models\StudentPracticeOption;
use App\Models\StudentPracticeQuiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentPracticeAttemptController extends Controller
{
    public function start(Request $request, StudentPracticeQuiz $practiceQuiz)
    {
        if ($practiceQuiz->student_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.'
            ], 403);
        }

        if ($practiceQuiz->status !== 'ready') {
            return response()->json([
                'status' => false,
                'message' => 'This practice quiz is not available.'
            ], 422);
        }

        $retake = $request->boolean('retake');

        $attempt = null;

        if (!$retake) {
            $attempt = StudentPracticeAttempt::where(
                'practice_quiz_id',
                $practiceQuiz->id
            )
                ->where('student_id', $request->user()->id)
                ->where('status', 'in_progress')
                ->latest()
                ->first();
        }

        if (!$attempt) {
            $attempt = StudentPracticeAttempt::create([
                'practice_quiz_id' => $practiceQuiz->id,
                'student_id' => $request->user()->id,
                'score' => 0,
                'total_marks' => $practiceQuiz->total_marks,
                'status' => 'in_progress',
                'started_at' => now(),
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Practice quiz started.',
            'attempt_id' => $attempt->id
        ]);
    }

    public function show(Request $request, StudentPracticeAttempt $attempt)
    {
        if ($attempt->student_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.'
            ], 403);
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'status' => false,
                'message' => 'This attempt has already been submitted.'
            ], 422);
        }

        $attempt->load('practiceQuiz.questions.options', 'answers');

        $questions = $attempt->practiceQuiz->questions->map(function ($question) use ($attempt) {
            $answer = $attempt->answers->firstWhere(
                'practice_question_id',
                $question->id
            );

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
                'selected_option_id' => $answer?->selected_option_id,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => [
                'attempt_id' => $attempt->id,
                'quiz_title' => $attempt->practiceQuiz->title,
                'questions' => $questions,
            ]
        ]);
    }

    public function saveAnswer(Request $request)
    {
        $validated = $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:student_practice_attempts,id'],
            'question_id' => ['required', 'integer', 'exists:student_practice_questions,id'],
            'option_id' => ['required', 'integer', 'exists:student_practice_options,id'],
        ]);

        $attempt = StudentPracticeAttempt::where('id', $validated['attempt_id'])
            ->where('student_id', $request->user()->id)
            ->first();

        if (!$attempt) {
            return response()->json([
                'status' => false,
                'message' => 'Attempt not found.'
            ], 404);
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'status' => false,
                'message' => 'This attempt is already submitted.'
            ], 422);
        }

        $questionBelongsToQuiz = $attempt->practiceQuiz
            ->questions()
            ->where('id', $validated['question_id'])
            ->exists();

        if (!$questionBelongsToQuiz) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid question for this practice quiz.'
            ], 422);
        }

        $optionBelongsToQuestion = StudentPracticeOption::where(
            'id',
            $validated['option_id']
        )
            ->where('practice_question_id', $validated['question_id'])
            ->exists();

        if (!$optionBelongsToQuestion) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid option for this question.'
            ], 422);
        }

        StudentPracticeAnswer::updateOrCreate(
            [
                'practice_attempt_id' => $attempt->id,
                'practice_question_id' => $validated['question_id'],
            ],
            [
                'selected_option_id' => $validated['option_id'],
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Answer saved.'
        ]);
    }

    public function submit(Request $request, StudentPracticeAttempt $attempt)
    {
        if ($attempt->student_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.'
            ], 403);
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'status' => false,
                'message' => 'This attempt has already been submitted.'
            ], 422);
        }

        DB::transaction(function () use ($attempt) {
            $attempt = StudentPracticeAttempt::whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($attempt->status !== 'in_progress') {
                return;
            }

            $questions = $attempt->practiceQuiz->questions()
                ->with('options')
                ->get();

            $score = 0;
            $totalMarks = 0;

            foreach ($questions as $question) {
                $totalMarks += $question->marks;

                $answer = StudentPracticeAnswer::where(
                    'practice_attempt_id',
                    $attempt->id
                )
                    ->where('practice_question_id', $question->id)
                    ->first();

                if (!$answer || !$answer->selected_option_id) {
                    continue;
                }

                $selectedOption = $question->options->firstWhere(
                    'id',
                    $answer->selected_option_id
                );

                if ($selectedOption && $selectedOption->is_correct) {
                    $score += $question->marks;
                }
            }

            $attempt->update([
                'score' => $score,
                'total_marks' => $totalMarks,
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        });

        return $this->result($request, $attempt->fresh());
    }

    public function result(Request $request, StudentPracticeAttempt $attempt)
    {
        if ($attempt->student_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.'
            ], 403);
        }

        if ($attempt->status !== 'completed') {
            return response()->json([
                'status' => false,
                'message' => 'This attempt has not been submitted yet.'
            ], 422);
        }

        $attempt->load([
            'practiceQuiz.questions.options',
            'answers'
        ]);

        $questions = $attempt->practiceQuiz->questions->map(function ($question) use ($attempt) {
            $answer = $attempt->answers->firstWhere(
                'practice_question_id',
                $question->id
            );

            return [
                'id' => $question->id,
                'question_text' => $question->question_text,
                'explanation' => $question->explanation,
                'marks' => $question->marks,
                'selected_option_id' => $answer?->selected_option_id,
                'options' => $question->options->map(function ($option) use ($answer) {
                    return [
                        'id' => $option->id,
                        'option_text' => $option->option_text,
                        'is_correct' => $option->is_correct,
                        'is_selected' => $answer?->selected_option_id === $option->id,
                    ];
                }),
            ];
        });

        return response()->json([
            'status' => true,
            'data' => [
                'attempt_id' => $attempt->id,
                'quiz_title' => $attempt->practiceQuiz->title,
                'score' => $attempt->score,
                'total_marks' => $attempt->total_marks,
                'percentage' => $attempt->total_marks > 0
                    ? round(($attempt->score / $attempt->total_marks) * 100, 2)
                    : 0,
                'questions' => $questions,
            ]
        ]);
    }
}
