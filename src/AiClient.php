<?php

declare(strict_types=1);

final class AiClient
{
    public function __construct(
        private readonly string $apiUrl,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly int $timeout = 120,
    ) {
    }

    /**
     * @return array{meta: array, questions: list<array>}
     */
    public function generateQuiz(string $prompt): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('Не задан AI_API_KEY. Укажите ключ в файле .env');
        }

        $payload = [
            'model' => $this->model,
            'temperature' => 0.4,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Ты генерируешь тесты по языкам программирования. Отвечай только валидным JSON по запрошенной схеме.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ],
        ];

        $ch = curl_init($this->apiUrl);
        if ($ch === false) {
            throw new RuntimeException('Не удалось инициализировать HTTP-клиент');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => $this->timeout,
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new RuntimeException('Ошибка сети при обращении к ИИ: ' . $error);
        }

        if ($raw === false || $raw === '') {
            throw new RuntimeException('Пустой ответ от ИИ');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Некорректный JSON от API ИИ');
        }

        if ($status >= 400) {
            $message = $decoded['error']['message'] ?? ('HTTP ' . $status);
            throw new RuntimeException('Ошибка API ИИ: ' . $message);
        }

        $content = $decoded['choices'][0]['message']['content'] ?? null;
        if (!is_string($content) || trim($content) === '') {
            throw new RuntimeException('В ответе ИИ нет содержимого');
        }

        $quiz = self::extractJson($content);
        return QuizValidator::validate($quiz);
    }

    /**
     * @return array<string, mixed>
     */
    private static function extractJson(string $content): array
    {
        $content = trim($content);

        // Strip accidental markdown fences
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $content, $m)) {
            $content = trim($m[1]);
        }

        $data = json_decode($content, true);
        if (is_array($data)) {
            return $data;
        }

        // Try to find first JSON object in the text
        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $slice = substr($content, $start, $end - $start + 1);
            $data = json_decode($slice, true);
            if (is_array($data)) {
                return $data;
            }
        }

        throw new RuntimeException('Не удалось разобрать JSON с вопросами от ИИ');
    }
}
