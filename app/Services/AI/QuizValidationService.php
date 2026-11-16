<?php
namespace App\Services\AI;

use RuntimeException;

class QuizValidationService
{
    public function validate(array $data, int $expectedCount): array
    {
        if (
            !isset($data['questions']) ||
            !is_array($data['questions']) ||
            count($data['questions']) !== $expectedCount
        ) {
            throw new RuntimeException(
                "Expected exactly {$expectedCount} questions."
            );
        }

        $seenQuestions = [];

        foreach ($data['questions'] as $index => $question) {
            $questionNumber = $index + 1;

            if (
                !is_array($question) ||
                !isset($question['question']) ||
                !is_string($question['question']) ||
                trim($question['question']) === '' ||
                mb_strlen(trim($question['question'])) < 10 ||
                !isset($question['options']) ||
                !is_array($question['options']) ||
                count($question['options']) !== 4 ||
                !isset($question['correct_answer']) ||
                !is_string($question['correct_answer']) ||
                trim($question['correct_answer']) === '' ||
                !isset($question['explanation']) ||
                !is_string($question['explanation']) ||
                trim($question['explanation']) === '' ||
                !isset($question['marks']) ||
                !is_numeric($question['marks']) ||
                !is_finite((float) $question['marks']) ||
                (float) $question['marks'] <= 0
            ) {
                throw new RuntimeException(
                    "Invalid question structure at question {$questionNumber}."
                );
            }

            $normalizedQuestion = $this->normalizeText(
                $question['question']
            );

            if (isset($seenQuestions[$normalizedQuestion])) {
                throw new RuntimeException(
                    "Duplicate question found at question {$questionNumber}."
                );
            }

            $seenQuestions[$normalizedQuestion] = true;

            $seenOptions = [];
            $correctOptions = [];

            foreach ($question['options'] as $option) {
                if (
                    !is_array($option) ||
                    !isset($option['text']) ||
                    !is_string($option['text']) ||
                    trim($option['text']) === '' ||
                    !isset($option['is_correct']) ||
                    !is_bool($option['is_correct'])
                ) {
                    throw new RuntimeException(
                        "Invalid option structure at question {$questionNumber}."
                    );
                }

                $normalizedOption = $this->normalizeText(
                    $option['text']
                );

                if (isset($seenOptions[$normalizedOption])) {
                    throw new RuntimeException(
                        "Duplicate options found at question {$questionNumber}."
                    );
                }

                $seenOptions[$normalizedOption] = true;

                if ($option['is_correct']) {
                    $correctOptions[] = $option['text'];
                }
            }

            if (count($correctOptions) !== 1) {
                throw new RuntimeException(
                    "Question {$questionNumber} must have exactly one correct option."
                );
            }

            if (
                $this->normalizeText($correctOptions[0]) !==
                $this->normalizeText($question['correct_answer'])
            ) {
                throw new RuntimeException(
                    "Correct answer does not match the correct option at question {$questionNumber}."
                );
            }
        }

        return $data;
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text));

        $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);

        return preg_replace('/\s+/u', ' ', $text);
    }
}
