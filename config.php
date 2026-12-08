<?php

declare(strict_types=1);

if (!function_exists('load_env')) {
    /**
     * Load .env if present (KEY=VALUE lines).
     */
    function load_env(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            $value = trim($value, "\"'");
            if ($key !== '' && getenv($key) === false) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }
}

load_env(__DIR__ . '/.env');

return [
    'ai' => [
        'api_url' => getenv('AI_API_URL') ?: 'https://api.openai.com/v1/chat/completions',
        'api_key' => getenv('AI_API_KEY') ?: '',
        'model' => getenv('AI_MODEL') ?: 'gpt-4o-mini',
        'timeout' => (int) (getenv('AI_TIMEOUT') ?: 120),
    ],
    'quiz' => [
        'question_count' => 20,
        'languages' => [
            'PHP',
            'JavaScript',
            'TypeScript',
            'Python',
            'Java',
            'C#',
            'Go',
            'Rust',
            'SQL',
            'HTML/CSS',
            '1С',
        ],
        'levels' => [
            'beginner' => 'Начинающий',
            'intermediate' => 'Средний',
            'advanced' => 'Продвинутый',
        ],
    ],
];
