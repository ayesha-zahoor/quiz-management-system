<?php
namespace App\Services\AI;

use Illuminate\Support\Facades\Log;
use Throwable;

trait GeneratesUniqueQuestions
{
    protected function generateUniqueQuestions(
        QuizGenerationService $generator,
        QuizValidationService $validator,
        string $sourceText,
        int $count,
        string $difficulty,
        string $language,
        array $existingQuestions = [],
        ?callable $progress = null
    ): array {
        $progress ??= fn () => null;

        if (mb_strlen($sourceText) > 60000) {
            $sourceText = mb_substr($sourceText, 0, 60000);
            $progress('Your material is long, so only the first part will be used…', 8);
        }

        $all = [];
        $done = 0;

        while ($done < $count) {
            $batchSize = min($language === 'Urdu' ? 5 : 8, $count - $done);
            $known = array_merge($existingQuestions, array_column($all, 'question'));
            $pct = 10 + (int) (80 * $done / $count);
            $batch = null;
            $lastError = null;

            for ($attempt = 1; $attempt <= 3; $attempt++) {
                try {
                    $progress(
                        $attempt === 1
                            ? 'Writing questions ' . ($done + 1) . '–' . ($done + $batchSize) . " of {$count}…"
                            : "The last AI answer wasn't usable. Retrying (attempt {$attempt} of 3)…",
                        $pct
                    );

                    $draft = $generator->generateMcqQuiz(
                        $sourceText, $batchSize, $difficulty, $language, $known, $progress
                    );
                    $draft = $validator->validate($draft, $batchSize);
                    $this->assertUniqueQuestionContent($draft['questions'], $known);

                    $batch = $draft['questions'];
                    break;
                } catch (Throwable $e) {
                    $lastError = $e;
                    Log::warning("AI batch attempt {$attempt} failed", ['error' => $e->getMessage()]);
                }
            }

            if ($batch === null) {
                throw new \RuntimeException(
                    'Unable to generate unique questions after 3 attempts. Last error: '
                    . $lastError?->getMessage()
                );
            }

            $all = array_merge($all, $batch);
            $done += $batchSize;
        }

        return ['questions' => $all];
    }

    protected function assertUniqueQuestionContent(array $questions, array $existingQuestions = []): void
    {
        $seenQuestions = [];

        foreach ($existingQuestions as $existing) {
            $n = $this->normalizeQuizText($existing);
            if ($n !== '') {
                $seenQuestions[$n] = true;
            }
        }

        foreach ($questions as $question) {
            $text = $this->normalizeQuizText($question['question'] ?? '');

            if ($text === '') {
                throw new \RuntimeException('A generated question is empty.');
            }
            if (isset($seenQuestions[$text])) {
                throw new \RuntimeException('Duplicate question detected.');
            }
            $seenQuestions[$text] = true;

            $seenOptions = [];
            foreach (($question['options'] ?? []) as $option) {
                $o = $this->normalizeQuizText($option['text'] ?? '');
                if ($o === '') {
                    throw new \RuntimeException('A generated option is empty.');
                }
                if (isset($seenOptions[$o])) {
                    throw new \RuntimeException('Duplicate options detected in a question.');
                }
                $seenOptions[$o] = true;
            }
        }
    }

    protected function normalizeQuizText(string $text): string
    {
        $text = mb_strtolower(trim($text));
        return preg_replace('/[^\p{L}\p{N}]+/u', '', $text) ?? '';
    }

    /** Turns raw exceptions into messages a teacher can understand. */
    protected function friendlyError(Throwable $e): string
    {
        $m = strtolower($e->getMessage());

        return match (true) {
            str_contains($m, 'timed out'), str_contains($m, 'curl error 28')
                => 'The AI service took too long to respond. Try fewer questions or a shorter document.',
            str_contains($m, '429'), str_contains($m, 'quota'), str_contains($m, 'rate limit')
                => 'The AI service is receiving too many requests. Please wait a minute and try again.',
            str_contains($m, '503'), str_contains($m, 'overloaded'), str_contains($m, 'unavailable')
                => 'The AI service is busy right now. Please try again shortly.',
            str_contains($m, 'json')
                => 'The AI returned an unreadable answer. Please try again.',
            str_contains($m, 'unique'), str_contains($m, 'duplicate')
                => 'The AI kept producing repeated questions. Try again or add more material.',
            default => 'Something went wrong while generating the quiz. Please try again.',
        };
    }
}