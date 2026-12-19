<?php
namespace App\Jobs;

use App\Models\AiQuizGeneration;
use App\Services\AI\GeneratesUniqueQuestions;
use App\Services\AI\QuizGenerationService;
use App\Services\AI\QuizValidationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateAiQuizJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, GeneratesUniqueQuestions;

    public int $timeout = 900;
    public int $tries = 1;

    public function __construct(public int $generationId) {}

    public function handle(QuizGenerationService $generator, QuizValidationService $validator): void
    {
        set_time_limit(0);

        $generation = AiQuizGeneration::find($this->generationId);
        if (!$generation || $generation->status !== 'processing') {
            return;
        }

        $progress = function (string $message, ?int $percent = null) use ($generation) {
            $data = ['progress_message' => $message];
            if ($percent !== null) {
                $data['progress_percent'] = $percent;
            }
            $generation->update($data);
        };

        try {
            $draft = $this->generateUniqueQuestions(
                $generator, $validator,
                $generation->source_text,
                $generation->question_count,
                $generation->difficulty,
                $generation->language,
                [],
                $progress
            );

            $progress('Saving your questions…', 95);

            DB::transaction(function () use ($generation, $draft) {
                $base = intdiv($generation->total_marks, $generation->question_count);
                $extra = $generation->total_marks % $generation->question_count;

                foreach ($draft['questions'] as $i => $q) {
                    $dq = $generation->draftQuestions()->create([
                        'question_text' => $q['question'],
                        'explanation'   => $q['explanation'] ?? null,
                        'marks'         => $base + ($i < $extra ? 1 : 0),
                        'sort_order'    => $i + 1,
                    ]);

                    $dq->options()->createMany(array_map(fn ($o, $k) => [
                        'option_text' => $o['text'],
                        'is_correct'  => $o['is_correct'],
                        'sort_order'  => $k + 1,
                    ], $q['options'], array_keys($q['options'])));
                }
            });

            $generation->update([
                'status' => 'awaiting_review',
                'progress_message' => 'Done!',
                'progress_percent' => 100,
            ]);
        } catch (Throwable $e) {
            Log::error('AI quiz generation failed', [
                'generation_id' => $generation->id,
                'error' => $e->getMessage(),
            ]);

            $generation->update([
                'status' => 'failed',
                'error_message' => $this->friendlyError($e),
                'progress_message' => null,
            ]);
        }
    }
}