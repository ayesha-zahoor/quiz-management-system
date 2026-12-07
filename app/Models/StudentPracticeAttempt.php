<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentPracticeAttempt extends Model
{
    protected $fillable = [
        'practice_quiz_id',
        'student_id',
        'score',
        'total_marks',
        'status',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function practiceQuiz(): BelongsTo
    {
        return $this->belongsTo(StudentPracticeQuiz::class, 'practice_quiz_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(StudentPracticeAnswer::class, 'practice_attempt_id');
    }
}
