<?php

declare(strict_types=1);

final class QuizValidator
{
    /**
     * @param array<string, mixed> $data
     * @return array{meta: array, questions: list<array>}
     */
    public static function validate(array $data, int $expectedCount = 20): array
    {
        if (!isset($data['questions']) || !is_array($data['questions'])) {
            throw new RuntimeException('В ответе ИИ отсутствует массив questions');
        }

        $questions = array_values($data['questions']);
        if (count($questions) !== $expectedCount) {
            throw new RuntimeException(
                "Ожидалось {$expectedCount} вопросов, получено " . count($questions)
            );
        }

        $normalized = [];
        $seenIds = [];

        foreach ($questions as $index => $item) {
            if (!is_array($item)) {
                throw new RuntimeException('Вопрос #' . ($index + 1) . ' имеет неверный формат');
            }

            $id = (string) ($item['id'] ?? ('q' . ($index + 1)));
            if (isset($seenIds[$id])) {
                throw new RuntimeException("Дублирующийся id вопроса: {$id}");
            }
            $seenIds[$id] = true;

            $questionText = trim((string) ($item['question'] ?? ''));
            if ($questionText === '') {
                throw new RuntimeException("Пустой текст вопроса у {$id}");
            }

            $optionsRaw = $item['options'] ?? null;
            if (!is_array($optionsRaw) || count($optionsRaw) !== 4) {
                throw new RuntimeException("У вопроса {$id} должно быть ровно 4 варианта");
            }

            $options = [];
            $optionIds = [];
            foreach ($optionsRaw as $opt) {
                if (!is_array($opt)) {
                    throw new RuntimeException("Некорректный вариант в {$id}");
                }
                $optId = strtolower(trim((string) ($opt['id'] ?? '')));
                $optText = trim((string) ($opt['text'] ?? ''));
                if ($optId === '' || $optText === '') {
                    throw new RuntimeException("Пустой вариант ответа в {$id}");
                }
                if (isset($optionIds[$optId])) {
                    throw new RuntimeException("Дублирующийся вариант {$optId} в {$id}");
                }
                $optionIds[$optId] = true;
                $options[] = ['id' => $optId, 'text' => $optText];
            }

            $correct = strtolower(trim((string) ($item['correct_option_id'] ?? '')));
            if (!isset($optionIds[$correct])) {
                throw new RuntimeException("correct_option_id не найден среди вариантов в {$id}");
            }

            $explanation = trim((string) ($item['explanation'] ?? ''));
            if ($explanation === '') {
                throw new RuntimeException("Отсутствует explanation у {$id}");
            }

            $normalized[] = [
                'id' => $id,
                'type' => 'single',
                'question' => $questionText,
                'options' => $options,
                'correct_option_id' => $correct,
                'explanation' => $explanation,
            ];
        }

        $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];

        return [
            'meta' => [
                'language' => (string) ($meta['language'] ?? ''),
                'level' => (string) ($meta['level'] ?? ''),
                'topic' => (string) ($meta['topic'] ?? ''),
                'question_count' => $expectedCount,
            ],
            'questions' => $normalized,
        ];
    }
}
