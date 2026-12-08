<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$quiz = $_SESSION['quiz'] ?? null;
$answers = $_SESSION['answers'] ?? [];

if (!is_array($quiz) || empty($quiz['questions'])) {
    header('Location: index.php');
    exit;
}

$questions = $quiz['questions'];
$total = count($questions);
$correctCount = 0;
$rows = [];

foreach ($questions as $q) {
    $qid = (string) $q['id'];
    $answer = $answers[$qid] ?? null;
    $isCorrect = is_array($answer) && !empty($answer['correct']);
    if ($isCorrect) {
        $correctCount++;
    }

    $selectedId = is_array($answer) ? (string) ($answer['selected_option_id'] ?? '') : '';
    $selectedText = '—';
    foreach ($q['options'] as $opt) {
        if ($opt['id'] === $selectedId) {
            $selectedText = $opt['text'];
            break;
        }
    }

    $correctText = '';
    foreach ($q['options'] as $opt) {
        if ($opt['id'] === $q['correct_option_id']) {
            $correctText = $opt['text'];
            break;
        }
    }

    $rows[] = [
        'id' => $qid,
        'question' => $q['question'],
        'correct' => $isCorrect,
        'selected' => $selectedText,
        'right' => $correctText,
        'explanation' => (string) $q['explanation'],
        'answered' => is_array($answer),
    ];
}

$percent = $total > 0 ? (int) round(($correctCount / $total) * 100) : 0;
$meta = $quiz['meta'] ?? [];
$levelLabels = $config['quiz']['levels'];
$levelKey = (string) ($meta['level'] ?? '');
$levelLabel = $levelLabels[$levelKey] ?? $levelKey;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Результат — CodeQuiz</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="wrap">
    <div class="brand">
      <strong>CodeQuiz</strong>
      <span>Результаты</span>
    </div>

    <div class="panel">
      <h1>Тест завершён</h1>
      <p class="lead">
        <?= h((string) ($meta['language'] ?? '')) ?>
        · <?= h($levelLabel) ?>
        <?php if (!empty($meta['topic'])): ?>
          · <?= h((string) $meta['topic']) ?>
        <?php endif; ?>
      </p>

      <p class="score"><span><?= $correctCount ?></span> / <?= $total ?> (<?= $percent ?>%)</p>

      <div class="actions">
        <a class="btn" href="index.php">Новый тест</a>
      </div>

      <div class="list">
        <?php foreach ($rows as $i => $row): ?>
          <div class="item">
            <div class="meta">
              Вопрос <?= $i + 1 ?> ·
              <?= $row['correct'] ? 'верно' : ($row['answered'] ? 'неверно' : 'без ответа') ?>
            </div>
            <div><?= format_rich_text($row['question']) ?></div>
            <?php if (!$row['correct']): ?>
              <p class="hint">Ваш ответ: <?= format_rich_text($row['selected']) ?></p>
              <p class="hint">Правильный: <?= format_rich_text($row['right']) ?></p>
            <?php endif; ?>
            <p><?= format_rich_text($row['explanation']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</body>
</html>
<?php
// Keep session for review; clear on new generation
?>
