<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Метод не поддерживается'], 405);
}

$quiz = $_SESSION['quiz'] ?? null;
if (!is_array($quiz) || empty($quiz['questions'])) {
    json_response(['ok' => false, 'error' => 'Тест не найден. Создайте новый.'], 404);
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$questionId = trim((string) ($payload['question_id'] ?? ''));
$selected = strtolower(trim((string) ($payload['selected_option_id'] ?? '')));

$question = null;
foreach ($quiz['questions'] as $q) {
    if (($q['id'] ?? '') === $questionId) {
        $question = $q;
        break;
    }
}

if ($question === null) {
    json_response(['ok' => false, 'error' => 'Вопрос не найден'], 404);
}

$correct = (string) $question['correct_option_id'];
$isCorrect = $selected === $correct;

$_SESSION['answers'][$questionId] = [
    'selected_option_id' => $selected,
    'correct' => $isCorrect,
];

$response = [
    'ok' => true,
    'correct' => $isCorrect,
    'correct_option_id' => $correct,
];

if (!$isCorrect) {
    $response['explanation'] = (string) $question['explanation'];
}

json_response($response);
