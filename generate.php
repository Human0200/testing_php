<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Метод не поддерживается'], 405);
}

$language = trim((string) ($_POST['language'] ?? ''));
$level = trim((string) ($_POST['level'] ?? 'intermediate'));
$topic = trim((string) ($_POST['topic'] ?? ''));

$allowedLanguages = $config['quiz']['languages'];
$allowedLevels = array_keys($config['quiz']['levels']);
$count = (int) $config['quiz']['question_count'];

if ($language === '' || !in_array($language, $allowedLanguages, true)) {
    json_response(['ok' => false, 'error' => 'Выберите язык программирования'], 422);
}

if (!in_array($level, $allowedLevels, true)) {
    json_response(['ok' => false, 'error' => 'Некорректный уровень сложности'], 422);
}

try {
    $demo = (getenv('AI_DEMO') ?: '0') === '1';

    if ($demo) {
        $demoPath = __DIR__ . '/data/demo_quiz.json';
        $raw = is_file($demoPath) ? (string) file_get_contents($demoPath) : '';
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Не удалось загрузить demo_quiz.json');
        }
        $quiz = QuizValidator::validate($decoded, $count);
    } else {
        $prompt = PromptBuilder::build($language, $level, $topic, $count);
        $client = new AiClient(
            $config['ai']['api_url'],
            $config['ai']['api_key'],
            $config['ai']['model'],
            $config['ai']['timeout'],
        );
        $quiz = $client->generateQuiz($prompt);
    }

    // Force meta from user selection
    $quiz['meta']['language'] = $language;
    $quiz['meta']['level'] = $level;
    $quiz['meta']['topic'] = $topic !== '' ? $topic : 'общие основы языка';
    $quiz['meta']['question_count'] = $count;

    $_SESSION['quiz'] = $quiz;
    $_SESSION['answers'] = [];
    $_SESSION['started_at'] = time();

    json_response(['ok' => true, 'redirect' => 'quiz.php']);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 500);
}
