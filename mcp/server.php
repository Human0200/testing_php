#!/usr/bin/env php
<?php

declare(strict_types=1);

// Ensure all warnings/errors go to STDERR, never STDOUT (reserved for JSON-RPC).
ini_set('display_errors', 'stderr');
ini_set('log_errors', '1');

$rootDir = dirname(__DIR__);
$config = require $rootDir . '/config.php';

require_once $rootDir . '/src/PromptBuilder.php';
require_once $rootDir . '/src/QuizValidator.php';
require_once $rootDir . '/src/QuizStorage.php';

const SUPPORTED_PROTOCOLS = ['2025-03-26', '2024-11-05'];

/**
 * Write a single JSON-RPC 2.0 message to STDOUT.
 *
 * @param array<string, mixed> $message
 */
function send_message(array $message): void
{
    $json = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return;
    }
    fwrite(STDOUT, $json . "\n");
    fflush(STDOUT);
}

/**
 * @param int|string|null $id
 * @param array<string, mixed> $result
 */
function send_result(int|string|null $id, array $result): void
{
    send_message([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => $result,
    ]);
}

/**
 * @param int|string|null $id
 */
function send_error(int|string|null $id, int $code, string $message): void
{
    send_message([
        'jsonrpc' => '2.0',
        'id' => $id,
        'error' => [
            'code' => $code,
            'message' => $message,
        ],
    ]);
}

/**
 * @return array<int, array<string, mixed>>
 */
function get_tool_definitions(array $config): array
{
    $languages = $config['quiz']['languages'];
    $levels = array_keys($config['quiz']['levels']);
    $count = (int) $config['quiz']['question_count'];

    return [
        [
            'name' => 'get_quiz_config',
            'description' => 'Возвращает доступные языки, уровни сложности, требуемое количество вопросов и шаблон промпта/схемы для генерации теста CodeQuiz.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'language' => [
                        'type' => 'string',
                        'description' => 'Язык программирования (опционально, для подстановки в промпт).',
                    ],
                    'level' => [
                        'type' => 'string',
                        'enum' => $levels,
                        'description' => 'Уровень сложности (опционально).',
                    ],
                    'topic' => [
                        'type' => 'string',
                        'description' => 'Тема или фокус теста (опционально).',
                    ],
                ],
                'additionalProperties' => false,
            ],
        ],
        [
            'name' => 'save_quiz',
            'description' => "Валидирует и сохраняет сгенерированный тест из {$count} вопросов в CodeQuiz, возвращая id и ссылку для прохождения в браузере.",
            'inputSchema' => [
                'type' => 'object',
                'required' => ['language', 'level', 'questions'],
                'properties' => [
                    'id' => [
                        'type' => 'string',
                        'description' => 'Необязательный идентификатор теста (латиница, цифры, - и _). Если не указан, генерируется автоматически.',
                    ],
                    'language' => [
                        'type' => 'string',
                        'enum' => $languages,
                        'description' => 'Язык программирования.',
                    ],
                    'level' => [
                        'type' => 'string',
                        'enum' => $levels,
                        'description' => 'Уровень сложности.',
                    ],
                    'topic' => [
                        'type' => 'string',
                        'description' => 'Тема или фокус теста.',
                    ],
                    'questions' => [
                        'type' => 'array',
                        'description' => "Ровно {$count} вопросов формата single-choice с 4 вариантами (a-d), правильным ответом и объяснением.",
                        'minItems' => $count,
                        'maxItems' => $count,
                        'items' => [
                            'type' => 'object',
                            'required' => ['id', 'question', 'options', 'correct_option_id', 'explanation'],
                            'properties' => [
                                'id' => ['type' => 'string'],
                                'type' => ['type' => 'string', 'enum' => ['single']],
                                'question' => ['type' => 'string'],
                                'options' => [
                                    'type' => 'array',
                                    'minItems' => 4,
                                    'maxItems' => 4,
                                    'items' => [
                                        'type' => 'object',
                                        'required' => ['id', 'text'],
                                        'properties' => [
                                            'id' => ['type' => 'string'],
                                            'text' => ['type' => 'string'],
                                        ],
                                    ],
                                ],
                                'correct_option_id' => ['type' => 'string'],
                                'explanation' => ['type' => 'string'],
                            ],
                        ],
                    ],
                ],
                'additionalProperties' => false,
            ],
        ],
        [
            'name' => 'list_quizzes',
            'description' => 'Возвращает список всех сохранённых тестов, созданных через MCP.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => (object) [],
                'additionalProperties' => false,
            ],
        ],
        [
            'name' => 'get_quiz',
            'description' => 'Читает сохранённый тест по его id.',
            'inputSchema' => [
                'type' => 'object',
                'required' => ['id'],
                'properties' => [
                    'id' => [
                        'type' => 'string',
                        'description' => 'Идентификатор теста.',
                    ],
                    'include_answers' => [
                        'type' => 'boolean',
                        'description' => 'Включать ли correct_option_id и explanation (по умолчанию true).',
                    ],
                ],
                'additionalProperties' => false,
            ],
        ],
        [
            'name' => 'delete_quiz',
            'description' => 'Удаляет сохранённый тест по его id.',
            'inputSchema' => [
                'type' => 'object',
                'required' => ['id'],
                'properties' => [
                    'id' => [
                        'type' => 'string',
                        'description' => 'Идентификатор теста для удаления.',
                    ],
                ],
                'additionalProperties' => false,
            ],
        ],
    ];
}

/**
 * @param array<string, mixed> $args
 * @return array<string, mixed>
 */
function handle_tool_call(string $name, array $args, array $config): array
{
    $count = (int) $config['quiz']['question_count'];
    $baseUrl = rtrim(getenv('CODEQUIZ_BASE_URL') ?: 'http://localhost:8080', '/');

    switch ($name) {
        case 'get_quiz_config':
            $language = (string) ($args['language'] ?? 'PHP');
            $level = (string) ($args['level'] ?? 'intermediate');
            $topic = (string) ($args['topic'] ?? 'общие основы языка');

            return [
                'languages' => $config['quiz']['languages'],
                'levels' => $config['quiz']['levels'],
                'question_count' => $count,
                'prompt' => PromptBuilder::build($language, $level, $topic, $count),
            ];

        case 'save_quiz':
            $language = trim((string) ($args['language'] ?? ''));
            $level = trim((string) ($args['level'] ?? ''));
            $topic = trim((string) ($args['topic'] ?? ''));
            $questions = $args['questions'] ?? null;
            $id = isset($args['id']) ? (string) $args['id'] : null;

            if (!in_array($language, $config['quiz']['languages'], true)) {
                throw new InvalidArgumentException('Неподдерживаемый язык: ' . $language);
            }
            if (!array_key_exists($level, $config['quiz']['levels'])) {
                throw new InvalidArgumentException('Неподдерживаемый уровень: ' . $level);
            }
            if (!is_array($questions)) {
                throw new InvalidArgumentException('Поле questions должно быть массивом');
            }

            $validated = QuizValidator::validate([
                'meta' => [
                    'language' => $language,
                    'level' => $level,
                    'topic' => $topic !== '' ? $topic : 'общие основы языка',
                    'question_count' => $count,
                ],
                'questions' => $questions,
            ], $count);

            $validated['meta']['language'] = $language;
            $validated['meta']['level'] = $level;
            $validated['meta']['topic'] = $topic !== '' ? $topic : 'общие основы языка';
            $validated['meta']['question_count'] = $count;

            $saved = QuizStorage::save($validated, $id);

            return [
                'ok' => true,
                'id' => $saved['id'],
                'url' => $baseUrl . '/quiz.php?id=' . rawurlencode($saved['id']),
                'meta' => $saved['meta'],
            ];

        case 'list_quizzes':
            $items = QuizStorage::listAll();
            foreach ($items as &$item) {
                $item['url'] = $baseUrl . '/quiz.php?id=' . rawurlencode($item['id']);
            }
            unset($item);

            return [
                'count' => count($items),
                'quizzes' => $items,
            ];

        case 'get_quiz':
            $id = (string) ($args['id'] ?? '');
            $includeAnswers = (bool) ($args['include_answers'] ?? true);
            $quiz = QuizStorage::load($id);
            if ($quiz === null) {
                throw new RuntimeException('Тест не найден: ' . $id);
            }
            if (!$includeAnswers) {
                $quiz['questions'] = array_map(static fn (array $q): array => [
                    'id' => $q['id'],
                    'type' => $q['type'] ?? 'single',
                    'question' => $q['question'],
                    'options' => $q['options'],
                ], $quiz['questions']);
            }

            return $quiz;

        case 'delete_quiz':
            $id = (string) ($args['id'] ?? '');
            if (!QuizStorage::delete($id)) {
                throw new RuntimeException('Тест не найден или не удалось удалить: ' . $id);
            }

            return ['ok' => true, 'deleted_id' => $id];

        default:
            throw new InvalidArgumentException('Неизвестный инструмент: ' . $name);
    }
}

while (($line = fgets(STDIN)) !== false) {
    $line = trim($line);
    if ($line === '') {
        continue;
    }

    $request = json_decode($line, true);
    if (!is_array($request)) {
        send_error(null, -32700, 'Parse error');
        continue;
    }

    $id = $request['id'] ?? null;
    $method = (string) ($request['method'] ?? '');
    $params = is_array($request['params'] ?? null) ? $request['params'] : [];
    $isNotification = !array_key_exists('id', $request);

    if ($method === '') {
        if (!$isNotification) {
            send_error($id, -32600, 'Invalid Request');
        }
        continue;
    }

    if ($isNotification) {
        // Notifications (e.g. notifications/initialized, notifications/cancelled) require no response.
        continue;
    }

    try {
        switch ($method) {
            case 'initialize':
                $requestedVersion = (string) ($params['protocolVersion'] ?? '2024-11-05');
                $protocolVersion = in_array($requestedVersion, SUPPORTED_PROTOCOLS, true)
                    ? $requestedVersion
                    : '2024-11-05';

                send_result($id, [
                    'protocolVersion' => $protocolVersion,
                    'capabilities' => [
                        'tools' => [
                            'listChanged' => false,
                        ],
                    ],
                    'serverInfo' => [
                        'name' => 'codequiz-mcp',
                        'version' => '1.0.0',
                    ],
                ]);
                break;

            case 'ping':
                send_result($id, (object) []);
                break;

            case 'tools/list':
                $config = require $rootDir . '/config.php';
                send_result($id, [
                    'tools' => get_tool_definitions($config),
                ]);
                break;

            case 'tools/call':
                $config = require $rootDir . '/config.php';
                $toolName = (string) ($params['name'] ?? '');
                $toolArgs = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

                try {
                    $result = handle_tool_call($toolName, $toolArgs, $config);
                    send_result($id, [
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => (string) json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            ],
                        ],
                        'isError' => false,
                    ]);
                } catch (Throwable $e) {
                    send_result($id, [
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => $e->getMessage(),
                            ],
                        ],
                        'isError' => true,
                    ]);
                }
                break;

            default:
                send_error($id, -32601, 'Method not found: ' . $method);
                break;
        }
    } catch (Throwable $e) {
        send_error($id, -32603, $e->getMessage());
    }
}
