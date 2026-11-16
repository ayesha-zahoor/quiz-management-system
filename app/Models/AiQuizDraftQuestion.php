<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiQuizDraftQuestion extends Model
{
    protected $fillable = [
        'generation_id',
        'question_text',
        'explanation',
        'image_url',
        'marks',
        'sort_order',
         'is_selected',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'integer',
            'sort_order' => 'integer',
            'is_selected' => 'boolean',
        ];
    }

    public function generation(): BelongsTo
    {
        return $this->belongsTo(AiQuizGeneration::class, 'generation_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(AiQuizDraftOption::class, 'draft_question_id');
    }
}
