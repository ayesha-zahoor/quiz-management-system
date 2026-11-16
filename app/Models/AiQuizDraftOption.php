<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiQuizDraftOption extends Model
{
    protected $fillable = [
        'draft_question_id',
        'option_text',
        'image_url',
        'is_correct',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function draftQuestion(): BelongsTo
    {
        return $this->belongsTo(AiQuizDraftQuestion::class, 'draft_question_id');
    }
}