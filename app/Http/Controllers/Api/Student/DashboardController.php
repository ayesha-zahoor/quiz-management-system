<?php
namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $student = request()->user();

        $attempts = QuizAttempt::where('student_id', $student->id);

        $totalAttempts = (clone $attempts)->count();

        $completedAttempts = (clone $attempts)
            ->where('status', 'completed')
            ->count();

        $inProgressAttempts = (clone $attempts)
            ->where('status', 'in_progress')
            ->count();

        $classIds = DB::table('class_student')
            ->where('user_id', $student->id)
            ->pluck('class_id');

        $attemptedQuizIds = QuizAttempt::where('student_id', $student->id)
            ->select('quiz_id');

        $availableQuizzes = Quiz::where('institute_id', $student->institute_id)
            ->where('is_published', true)
            ->whereIn('class_id', $classIds)
            ->whereNotIn('id', $attemptedQuizIds)
            ->count();

        $completedRecords = QuizAttempt::with('quiz:id,total_marks')
            ->where('student_id', $student->id)
            ->where('status', 'completed')
            ->get(['id', 'quiz_id', 'score']);

        $earnedMarks = $completedRecords->sum(function ($attempt) {
            return (float) ($attempt->score ?? 0);
        });

        $possibleMarks = $completedRecords->sum(function ($attempt) {
            return (float) ($attempt->quiz->total_marks ?? 0);
        });

        $scorePercentage = $possibleMarks > 0
            ? round(($earnedMarks / $possibleMarks) * 100, 1)
            : 0;

        return response()->json([
            'success' => true,
            'message' => 'Student dashboard data retrieved successfully.',
            'data' => [
                'available_quizzes' => $availableQuizzes,
                'total_attempts' => $totalAttempts,
                'completed_attempts' => $completedAttempts,
                'in_progress_attempts' => $inProgressAttempts,
                'earned_marks' => $earnedMarks,
                'possible_marks' => $possibleMarks,
                'score_percentage' => $scorePercentage,
            ],
        ]);
    }
}
