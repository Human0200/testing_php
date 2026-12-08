<?php

declare(strict_types=1);

final class QuizStorage
{
    public const QUIZZES_DIR = __DIR__ . '/../data/quizzes';

    public static function ensureDir(): void
    {
        if (!is_dir(self::QUIZZES_DIR)) {
            if (!mkdir(self::QUIZZES_DIR, 0775, true) && !is_dir(self::QUIZZES_DIR)) {
                throw new RuntimeException('Не удалось создать директорию для хранения тестов');
            }
        }
    }

    public static function sanitizeId(string $id): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?? '';
        return trim($clean);
    }

    /**
     * @param array{meta: array, questions: list<array>} $quiz
     * @return array{id: string, path: string, meta: array}
     */
    public static function save(array $quiz, ?string $id = null): array
    {
        self::ensureDir();

        $quizId = $id !== null ? self::sanitizeId($id) : '';
        if ($quizId === '') {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', (string) ($quiz['meta']['language'] ?? 'quiz')) ?? 'quiz');
            $slug = trim($slug, '-') ?: 'quiz';
            $quizId = $slug . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2));
        }

        $quiz['meta']['id'] = $quizId;
        $quiz['meta']['created_at'] = $quiz['meta']['created_at'] ?? date('c');
        $quiz['meta']['source'] = $quiz['meta']['source'] ?? 'mcp';

        $path = self::QUIZZES_DIR . '/' . $quizId . '.json';
        $json = json_encode($quiz, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || file_put_contents($path, $json . "\n") === false) {
            throw new RuntimeException('Не удалось сохранить файл теста');
        }

        return [
            'id' => $quizId,
            'path' => $path,
            'meta' => $quiz['meta'],
        ];
    }

    /**
     * @return array{meta: array, questions: list<array>}|null
     */
    public static function load(string $id): ?array
    {
        $quizId = self::sanitizeId($id);
        if ($quizId === '') {
            return null;
        }

        $path = self::QUIZZES_DIR . '/' . $quizId . '.json';
        if (!is_file($path)) {
            return null;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['questions'])) {
            return null;
        }

        return $decoded;
    }

    /**
     * @return list<array{id: string, language: string, level: string, topic: string, question_count: int, created_at: string}>
     */
    public static function listAll(): array
    {
        if (!is_dir(self::QUIZZES_DIR)) {
            return [];
        }

        $files = glob(self::QUIZZES_DIR . '/*.json');
        if ($files === false) {
            return [];
        }

        $items = [];
        foreach ($files as $file) {
            $raw = file_get_contents($file);
            if ($raw === false) {
                continue;
            }
            $data = json_decode($raw, true);
            if (!is_array($data) || !isset($data['questions']) || !is_array($data['questions'])) {
                continue;
            }
            $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
            $id = basename($file, '.json');
            $items[] = [
                'id' => $id,
                'language' => (string) ($meta['language'] ?? 'Unknown'),
                'level' => (string) ($meta['level'] ?? 'intermediate'),
                'topic' => (string) ($meta['topic'] ?? ''),
                'question_count' => count($data['questions']),
                'created_at' => (string) ($meta['created_at'] ?? date('c', (int) filemtime($file))),
            ];
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));

        return $items;
    }

    public static function delete(string $id): bool
    {
        $quizId = self::sanitizeId($id);
        if ($quizId === '') {
            return false;
        }

        $path = self::QUIZZES_DIR . '/' . $quizId . '.json';
        if (!is_file($path)) {
            return false;
        }

        return unlink($path);
    }
}
