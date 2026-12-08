<?php

declare(strict_types=1);

session_start();

$config = require __DIR__ . '/config.php';

require_once __DIR__ . '/src/PromptBuilder.php';
require_once __DIR__ . '/src/QuizValidator.php';
require_once __DIR__ . '/src/QuizStorage.php';
require_once __DIR__ . '/src/AiClient.php';

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_rich_text(?string $value): string
{
    $text = (string) $value;
    $parts = preg_split('/```(?:[a-zA-Z0-9_-]+)?\n([\s\S]*?)```/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return h($text);
    }

    $out = '';
    foreach ($parts as $i => $part) {
        if ($i % 2 === 1) {
            $out .= '<pre class="code-block"><code>' . h(rtrim($part, "\r\n")) . '</code></pre>';
            continue;
        }
        $escaped = h($part);
        $escaped = preg_replace('/`([^`]+)`/', '<code class="inline-code">$1</code>', $escaped) ?? $escaped;
        $out .= nl2br($escaped, false);
    }

    return $out;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
