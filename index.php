<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$languages = $config['quiz']['languages'];
$levels = $config['quiz']['levels'];
$count = (int) $config['quiz']['question_count'];
$demo = (getenv('AI_DEMO') ?: '0') === '1';
$hasKey = $demo || (($config['ai']['api_key'] ?? '') !== '');
$mcpQuizzes = QuizStorage::listAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CodeQuiz — тесты по языкам программирования</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="wrap">
    <div class="brand">
      <strong>CodeQuiz</strong>
      <span>ИИ-тесты по языкам программирования</span>
    </div>

    <div class="panel">
      <h1>Собери тест под себя</h1>
      <p class="lead">
        ИИ сформирует <?= $count ?> вопросов без ограничения по времени.
        При ошибке сразу покажем объяснение.
      </p>

      <?php if ($demo): ?>
        <p class="hint">Режим <code>AI_DEMO=1</code>: используется локальный демо-набор вопросов без вызова ИИ.</p>
      <?php elseif (!$hasKey): ?>
        <div class="error show">
          Не найден <code>AI_API_KEY</code>. Скопируйте <code>.env.example</code> в <code>.env</code>
          и укажите ключ OpenAI-совместимого API (или включите <code>AI_DEMO=1</code>).
        </div>
      <?php endif; ?>

      <form id="start-form" class="grid">
        <div class="grid two">
          <label>
            Язык программирования
            <select name="language" required>
              <?php foreach ($languages as $lang): ?>
                <option value="<?= h($lang) ?>" <?= $lang === 'PHP' ? 'selected' : '' ?>><?= h($lang) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>
            Уровень
            <select name="level" required>
              <?php foreach ($levels as $key => $label): ?>
                <option value="<?= h($key) ?>" <?= $key === 'intermediate' ? 'selected' : '' ?>><?= h($label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>

        <label>
          Тема / фокус (необязательно)
          <textarea name="topic" placeholder="Например: массивы и циклы, OOP, асинхронность, SQL JOIN…"></textarea>
        </label>

        <div class="actions">
          <button class="btn" type="submit" <?= $hasKey ? '' : 'disabled' ?>>Сгенерировать тест</button>
        </div>

        <div id="loader" class="loader" aria-live="polite">
          <div class="spinner"></div>
          <span>ИИ составляет <?= $count ?> вопросов… Обычно это занимает 20–60 секунд.</span>
        </div>
        <div id="error" class="error" role="alert"></div>
        <p class="hint">Ограничения по времени нет. Можно спокойно разбирать каждый вопрос.</p>
      </form>
    </div>

    <?php if (!empty($mcpQuizzes)): ?>
      <div class="panel" style="margin-top: 20px;">
        <h2 style="margin-top: 0;">Тесты, созданные через MCP</h2>
        <div class="list">
          <?php foreach ($mcpQuizzes as $item): ?>
            <div class="item" style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
              <div>
                <div class="meta">
                  <?= h($item['language']) ?>
                  · <?= h($levels[$item['level']] ?? $item['level']) ?>
                  · <?= (int) $item['question_count'] ?> вопр.
                </div>
                <div><?= h($item['topic'] !== '' ? $item['topic'] : 'общие основы языка') ?></div>
              </div>
              <a class="btn" href="quiz.php?id=<?= rawurlencode($item['id']) ?>">Пройти</a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script>
    const form = document.getElementById('start-form');
    const loader = document.getElementById('loader');
    const errorBox = document.getElementById('error');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      errorBox.classList.remove('show');
      errorBox.textContent = '';
      loader.classList.add('show');
      form.querySelector('button[type="submit"]').disabled = true;

      try {
        const body = new FormData(form);
        const res = await fetch('generate.php', { method: 'POST', body });
        const data = await res.json();
        if (!data.ok) {
          throw new Error(data.error || 'Не удалось создать тест');
        }
        window.location.href = data.redirect || 'quiz.php';
      } catch (err) {
        errorBox.textContent = err.message || 'Ошибка генерации';
        errorBox.classList.add('show');
        form.querySelector('button[type="submit"]').disabled = false;
      } finally {
        loader.classList.remove('show');
      }
    });
  </script>
</body>
</html>
