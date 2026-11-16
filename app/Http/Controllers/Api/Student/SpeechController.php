<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Free Urdu voice, no account and no API key.
 *
 * It uses Google Translate's public web endpoints. These are NOT an official, supported API:
 * Google can change or block them at any time, so treat this as a free option for a school-sized
 * project, not something to depend on for high-stakes use. Everything is cached, so each text is
 * requested from Google only once.
 *
 * POST /api/student/speech   { "text": "...", "translate": true|false }
 *   translate = true  -> the text is translated into Urdu first
 * Returns { success, url (MP3), text (the Urdu text that was spoken) }
 */
class SpeechController extends Controller
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';

    public function speak(Request $request)
    {
        $data = $request->validate([
            'text'      => 'required|string|max:1500',
            'translate' => 'sometimes|boolean',
        ]);

        $text = trim($data['text']);

        if (! empty($data['translate'])) {
            try {
                $text = $this->translateToUrdu($text);
            } catch (\Throwable $e) {
                 \Log::error("transaction failed". $e->getMessage(),[
                    'class'=>get_class($e),
                    'file'=>$e->getFile().':'.$e->getLine(),
                 ]);
                // report($e);

                return response()->json(['success' => false, 'message' => 'Translation is unavailable right now.'], 502);
            }
        }

        $path = 'tts/' . md5('google-ur|' . $text) . '.mp3';

        if (! Storage::disk('public')->exists($path)) {
            try {
                Storage::disk('public')->put($path, $this->speechAudio($text));
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['success' => false, 'message' => 'The Urdu voice is unavailable right now.'], 502);
            }
        }

        return response()->json([
            'success' => true,
            'url'     => '/storage/' . $path,
            'text'    => $text,
        ]);
    }
      public function translateBatch(Request $request)
{
    $data = $request->validate([
        'parts' => 'required|array|min:2|max:5',
        'parts.*' => 'required|string|max:1500',
    ]);

    try {
        $translatedParts = $this->translatePartsToUrdu(
            array_values($data['parts'])
        );

        return response()->json([
            'success' => true,
            'parts' => $translatedParts,
        ]);

    } catch (\Throwable $e) {
        \Log::error('Batch Urdu translation failed: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Urdu translation is unavailable right now.',
        ], 502);
    }
}
    // English -> Urdu text (cached forever, so each sentence is translated once)
   private function translateToUrdu(string $text): string
{
    return $this->translatePartsToUrdu([$text])[0];
}

private function translatePartsToUrdu(array $parts): array
{
    $cacheKey = 'translate_ur_batch_' . md5(
        json_encode($parts, JSON_UNESCAPED_UNICODE)
    );

    return Cache::rememberForever($cacheKey, function () use ($parts) {

        $input = json_encode(
            $parts,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $prompt = <<<PROMPT
Translate every item in the following JSON array into natural Urdu.

Rules:
1. Return exactly the same number of items.
2. Preserve the original order.
3. Translate the question and answer options accurately.
4. Keep numbers and mathematical values unchanged.
5. Do not add explanations or extra text.
6. Return valid JSON in this exact format:
{"parts":["Urdu translation 1","Urdu translation 2"]}

Input:
{$input}
PROMPT;

        $result = app(\App\Services\AI\GeminiService::class)
            ->generateJson($prompt);

        $translated = $result['parts'] ?? null;

        if (!is_array($translated) || count($translated) !== count($parts)) {
            throw new \RuntimeException('Invalid translated parts returned by Gemini.');
        }

        foreach ($translated as $part) {
            if (!is_string($part) || trim($part) === '') {
                throw new \RuntimeException('Gemini returned an empty translation.');
            }
        }

        return array_map('trim', $translated);
    });
}

    // Urdu text -> MP3 bytes. Google reads about 200 characters per request, so long text is sent in pieces.
    private function speechAudio(string $text): string
    {
        $audio = '';

        foreach ($this->chunks($text) as $chunk) {
            $response = Http::withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Referer'    => 'https://translate.google.com/',
                ])
                ->timeout(20)
                ->get('https://translate.google.com/translate_tts', [
                    'ie'      => 'UTF-8',
                    'client'  => 'tw-ob',
                    'tl'      => 'ur',
                    'q'       => $chunk,
                    'total'   => 1,
                    'idx'     => 0,
                    'textlen' => mb_strlen($chunk),
                ]);

            if ($response->failed() || $response->body() === '' || ! str_contains((string) $response->header('Content-Type'), 'audio')) {
                throw new \RuntimeException('The speech request failed.');
            }

            $audio .= $response->body();
        }

        return $audio;
    }

    // Splits text at sentence ends (and spaces if a sentence is very long) into pieces of at most $max characters
    private function chunks(string $text, int $max = 180): array
    {
        $text  = preg_replace('/\s+/u', ' ', trim($text));
        $parts = preg_split('/(?<=[۔.?؟!،,])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        $pieces = [];
        foreach ($parts as $part) {
            while (mb_strlen($part) > $max) {
                $cut      = mb_strrpos(mb_substr($part, 0, $max), ' ') ?: $max;
                $pieces[] = trim(mb_substr($part, 0, $cut));
                $part     = trim(mb_substr($part, $cut));
            }

            if ($part !== '') {
                $pieces[] = $part;
            }
        }

        $chunks  = [];
        $current = '';
        foreach ($pieces as $piece) {
            if ($current !== '' && mb_strlen($current . ' ' . $piece) > $max) {
                $chunks[] = $current;
                $current  = $piece;
            } else {
                $current = $current === '' ? $piece : $current . ' ' . $piece;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }
}