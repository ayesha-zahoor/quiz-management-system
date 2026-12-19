<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiQuizGeneration extends Model
{
    protected $fillable = [
        'institute_id',
        'teacher_id',
        'class_id',
        'subject_id',
        'quiz_title',
        'source_type',
        'source_file_name',
        'source_file_path',
        'source_text',
        'difficulty',
        'language',
        'question_count',
        'total_marks',
        'pass_marks',
        'time_limit_minutes',
        'status',
        'error_message',
        'generated_quiz_id',
        'progress_message',
        'progress_percent',
    ];
     protected $hidden = ['source_text'];
    protected function casts(): array
    {
        return [
            'question_count' => 'integer',
            'total_marks' => 'integer',
            'pass_marks' => 'integer',
            'time_limit_minutes' => 'integer',
        ];
    }

    public function draftQuestions(): HasMany
    {
        return $this->hasMany(AiQuizDraftQuestion::class, 'generation_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function generatedQuiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'generated_quiz_id');
    }
}
