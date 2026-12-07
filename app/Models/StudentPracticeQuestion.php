<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentPracticeQuestion extends Model
{
    protected $fillable = [
        'practice_quiz_id',
        'question_text',
        'explanation',
        'marks',
        'sort_order',
    ];

    public function practiceQuiz(): BelongsTo
    {
        return $this->belongsTo(StudentPracticeQuiz::class, 'practice_quiz_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(StudentPracticeOption::class, 'practice_question_id')
            ->orderBy('sort_order');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(StudentPracticeAnswer::class, 'practice_question_id');
    }
}




