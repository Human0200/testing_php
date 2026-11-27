<?php

declare(strict_types=1);

session_start();

$config = require __DIR__ . '/config.php';

require_once __DIR__ . '/src/PromptBuilder.php';
require_once __DIR__ . '/src/QuizValidator.php';
require_once __DIR__ . '/src/AiClient.php';

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
