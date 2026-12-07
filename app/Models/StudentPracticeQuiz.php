<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\StudentPracticeQuestion;
use App\Models\StudentPracticeAttempt;



class StudentPracticeQuiz extends Model
{
    protected $fillable = [
        'student_id',
        'institute_id',
        'title',
        'source_type',
        'source_file_name',
        'source_file_path',
        'source_text',
        'difficulty',
        'language',
        'question_count',
        'total_marks',
        'status',
        'error_message',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(StudentPracticeQuestion::class, 'practice_quiz_id')
            ->orderBy('sort_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(StudentPracticeAttempt::class, 'practice_quiz_id');
    }

}
