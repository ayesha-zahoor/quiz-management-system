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

        foreach ($data['questions'] as $index => $question) {
            if (
                !is_array($question) ||
                empty($question['question']) ||
                !isset($question['options']) ||
                !is_array($question['options']) ||
                count($question['options']) !== 4 ||
                empty($question['correct_answer']) ||
                empty($question['explanation']) ||
                !isset($question['marks']) ||
                !is_numeric($question['marks']) ||
                $question['marks'] <= 0
            ) {
                throw new RuntimeException(
                    'Invalid question structure at question ' . ($index + 1)
                );
            }

            $correctOptions = [];

            foreach ($question['options'] as $option) {
                if (
                    !is_array($option) ||
                    empty($option['text']) ||
                    !isset($option['is_correct']) ||
                    !is_bool($option['is_correct'])
                ) {
                    throw new RuntimeException(
                        'Invalid option structure at question ' . ($index + 1)
                    );
                }

                if ($option['is_correct']) {
                    $correctOptions[] = $option['text'];
                }
            }

            if (count($correctOptions) !== 1) {
                throw new RuntimeException(
                    'Each question must have exactly one correct option.'
                );
            }

            if (
                $correctOptions[0] !== $question['correct_answer']
            ) {
                throw new RuntimeException(
                    'Correct answer does not match the correct option.'
                );
            }
        }

        return $data;
    }
}