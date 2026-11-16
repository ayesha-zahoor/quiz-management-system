<?php
namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    private function sendRequest(string $prompt, bool $json = false): string
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        if (!$apiKey || !$model) {
            throw new RuntimeException('Gemini API configuration is missing.');
        }

        $generationConfig = [
            'maxOutputTokens' => 8192,
            'temperature' => 0.3,
        ];

        if ($json) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $response = Http::connectTimeout(30)
    ->timeout(120)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
            ->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => $generationConfig,
                ]
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Gemini API error: ' . $response->body()
            );
        }

        $generatedText = $response->json('candidates.0.content.parts.0.text');

        if (!$generatedText) {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return $generatedText;
    }

    public function generateText(string $prompt): string
    {
        return $this->sendRequest($prompt);
    }

    public function generateJson(string $prompt): array
    {
        $generatedText = $this->sendRequest($prompt, true);

        $decoded = json_decode($generatedText, true);

        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Gemini returned invalid JSON.');
        }

        return $decoded;
    }
}
