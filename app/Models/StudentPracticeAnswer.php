<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPracticeAnswer extends Model
{
    protected $fillable = [
        'practice_attempt_id',
        'practice_question_id',
        'selected_option_id',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(StudentPracticeAttempt::class, 'practice_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(StudentPracticeQuestion::class, 'practice_question_id');
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(StudentPracticeOption::class, 'selected_option_id');
    }
}