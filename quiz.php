<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$requestedId = trim((string) ($_GET['id'] ?? ''));
if ($requestedId !== '') {
    $loaded = QuizStorage::load($requestedId);
    if ($loaded !== null) {
        $currentId = (string) ($_SESSION['quiz']['meta']['id'] ?? '');
        $_SESSION['quiz'] = $loaded;
        if ($currentId !== ($loaded['meta']['id'] ?? $requestedId)) {
            $_SESSION['answers'] = [];
            $_SESSION['started_at'] = time();
        }
    }
}

$quiz = $_SESSION['quiz'] ?? null;
if (!is_array($quiz) || empty($quiz['questions'])) {
    header('Location: index.php');
    exit;
}

$meta = $quiz['meta'] ?? [];
$questions = $quiz['questions'];
$count = count($questions);

// Public payload without correct answers / explanations (checked server-side)
$publicQuestions = array_map(static function (array $q): array {
    return [
        'id' => $q['id'],
        'question' => $q['question'],
        'options' => $q['options'],
    ];
}, $questions);

$levelLabels = $config['quiz']['levels'];
$levelKey = (string) ($meta['level'] ?? '');
$levelLabel = $levelLabels[$levelKey] ?? $levelKey;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Тест — <?= h((string) ($meta['language'] ?? 'CodeQuiz')) ?></title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="wrap">
    <div class="brand">
      <strong>CodeQuiz</strong>
      <span><?= h((string) ($meta['language'] ?? '')) ?> · <?= h($levelLabel) ?></span>
    </div>

    <div class="panel">
      <div class="progress">
        <span id="counter">Вопрос 1 из <?= $count ?></span>
        <span>Без ограничения времени</span>
      </div>
      <div class="bar"><span id="bar"></span></div>

      <div id="question" class="question"></div>
      <div id="options" class="options"></div>

      <div id="feedback" class="feedback" aria-live="polite">
        <h3 id="feedback-title"></h3>
        <p id="feedback-text"></p>
      </div>

      <div class="actions">
        <button id="check-btn" class="btn" type="button">Проверить</button>
        <button id="next-btn" class="btn secondary" type="button" hidden>Далее</button>
      </div>
      <div id="error" class="error" role="alert"></div>
    </div>
  </div>

  <script>
    window.QUIZ = {
      questions: <?= json_encode($publicQuestions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
      total: <?= (int) $count ?>
    };
  </script>
  <script src="assets/quiz.js"></script>
</body>
</html>
