<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentPracticeOption extends Model
{
    protected $fillable = [
        'practice_question_id',
        'option_text',
        'is_correct',
        'sort_order',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(StudentPracticeQuestion::class, 'practice_question_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(StudentPracticeAnswer::class, 'selected_option_id');
    }
}
