<?php
namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    /** Optional callback so the UI can show "waiting / retrying" messages. */
    public $onWait = null;

    private function sendRequest(string $prompt, bool $json = false): string
    {
        $apiKey = config('services.gemini.api_key');
        $model  = config('services.gemini.model');

        if (!$apiKey || !$model) {
            throw new RuntimeException('Gemini API configuration is missing (api key).');
        }

        $config = [
            'maxOutputTokens' => (int) config('services.gemini.max_output_tokens', 16384),
            'temperature'     => 0.3,
        ];

        $budget = config('services.gemini.thinking_budget');
        if ($budget !== null && $budget !== '') {
            $config['thinkingConfig'] = ['thinkingBudget' => (int) $budget];
        }

        if ($json) {
            $config['responseMimeType'] = 'application/json';
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $payload = [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => $config,
        ];

        $delays = [5, 15, 30, 60];          // waits between retries
        $maxAttempts = count($delays) + 1;
        $response = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = Http::connectTimeout(30)
                    ->timeout(120)
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post($url, $payload);
            } catch (ConnectionException $e) {
                if ($attempt >= $maxAttempts) {
                    throw new RuntimeException('The AI service timed out or could not be reached.');
                }
                $this->wait($delays[$attempt - 1], 'The AI service is slow to respond');
                continue;
            }

            if ($response->successful()) {
                break;
            }

            $status = $response->status();
            $body = $response->body();

            // Daily quota will not recover in a minute, so do not retry it
            $dailyQuota = $status === 429 && str_contains($body, 'PerDay');
            $retryable = in_array($status, [429, 500, 502, 503, 504], true) && !$dailyQuota;

            if ($retryable && $attempt < $maxAttempts) {
                $reason = $status === 429
                    ? 'The AI service is busy (rate limit reached)'
                    : 'The AI service is temporarily unavailable';
                $this->wait($delays[$attempt - 1], $reason);
                continue;
            }

            throw new RuntimeException("Gemini API error {$status}: " . mb_substr($body, 0, 1000));
        }

        $data = $response->json();

        if (!empty($data['promptFeedback']['blockReason'])) {
            throw new RuntimeException('The AI blocked this request (blocked: ' . $data['promptFeedback']['blockReason'] . ').');
        }

        $candidate = $data['candidates'][0] ?? null;
        $finish = $candidate['finishReason'] ?? null;

        $text = '';
        foreach (($candidate['content']['parts'] ?? []) as $part) {
            if (!empty($part['thought'])) {
                continue;               // skip thinking parts
            }
            $text .= $part['text'] ?? '';
        }

        if (in_array($finish, ['SAFETY', 'PROHIBITED_CONTENT', 'RECITATION'], true)) {
            throw new RuntimeException("The AI blocked this content (blocked: {$finish}).");
        }

        if ($json && $finish === 'MAX_TOKENS') {
            throw new RuntimeException('The AI answer was too long and got cut off (MAX_TOKENS).');
        }

        if (trim($text) === '') {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return $text;
    }

    private function wait(int $seconds, string $reason): void
    {
        if (is_callable($this->onWait)) {
            ($this->onWait)("{$reason}. Waiting {$seconds}s, then retrying…");
        }
        sleep($seconds);
    }

    public function generateText(string $prompt): string
    {
        return $this->sendRequest($prompt);
    }

    public function generateJson(string $prompt): array
    {
        $text = trim($this->sendRequest($prompt, true));

        // Remove ```json fences if the model added them
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text);

        $decoded = json_decode($text, true);

        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Gemini returned invalid JSON.');
        }

        return $decoded;
    }
}