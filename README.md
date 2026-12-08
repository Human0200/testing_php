# CodeQuiz

Простое PHP-приложение: ИИ формирует тест из **20 вопросов** по языку программирования. Без таймера. При неверном ответе сразу показывается объяснение.

## Быстрый старт (Docker)

```bash
cp .env.example .env
# Укажите AI_API_KEY или оставьте AI_DEMO=1 для локального демо

docker compose up --build
```

Откройте http://localhost:8080

Остановка: `docker compose down`.

## Локально без Docker

```bash
cp .env.example .env
php -S localhost:8080
```

Нужны PHP 8.1+ и расширение `curl`.

## Как это работает

1. На главной выбираете язык, уровень и (опционально) тему.
2. `generate.php` отправляет промпт в OpenAI-совместимый Chat Completions API.
3. Ответ валидируется (`QuizValidator`) и кладётся в сессию.
4. В `quiz.php` вопросы идут по одному; проверка — через `answer.php`.
5. Неверный ответ → сервер возвращает `explanation`.
6. В конце — `result.php` с итогом и разбором ошибок.

## Промпт для ИИ

Полный шаблон: [`prompts/generate_test.md`](prompts/generate_test.md).

Кратко, что требует промпт:

- ровно 20 вопросов типа `single` с 4 вариантами (`a`–`d`);
- один правильный `correct_option_id`;
- формулировки на русском, код — на языке программирования;
- у каждого вопроса поле `explanation` (показывается при ошибке);
- ответ — **только JSON**, без markdown.

## Формат ответа ИИ

```json
{
  "meta": {
    "language": "PHP",
    "level": "intermediate",
    "topic": "массивы",
    "question_count": 20
  },
  "questions": [
    {
      "id": "q1",
      "type": "single",
      "question": "Текст вопроса",
      "options": [
        { "id": "a", "text": "вариант A" },
        { "id": "b", "text": "вариант B" },
        { "id": "c", "text": "вариант C" },
        { "id": "d", "text": "вариант D" }
      ],
      "correct_option_id": "b",
      "explanation": "Почему правильный ответ — b, и в чём ошибка типичных вариантов."
    }
  ]
}
```

Правила валидации на сервере:

| Поле | Правило |
|------|---------|
| `questions` | ровно 20 элементов |
| `options` | ровно 4, id уникальны |
| `correct_option_id` | один из `a`/`b`/`c`/`d` |
| `explanation` | обязателен, непустой |
| `id` вопросов | уникальны (`q1`…`q20`) |

## Конфиг `.env`

| Переменная | Описание |
|------------|----------|
| `AI_API_URL` | URL Chat Completions (по умолчанию OpenAI) |
| `AI_API_KEY` | API-ключ |
| `AI_MODEL` | модель, например `gpt-4o-mini` |
| `AI_TIMEOUT` | таймаут запроса в секундах |
| `AI_DEMO` | `1` — взять вопросы из `data/demo_quiz.json` без ИИ |

## Структура

```
index.php              # старт / настройки теста
generate.php           # генерация через ИИ
quiz.php               # прохождение
answer.php             # проверка ответа + explanation
result.php             # итог
prompts/generate_test.md
src/PromptBuilder.php
src/AiClient.php
src/QuizValidator.php
src/QuizStorage.php
mcp/server.php
data/demo_quiz.json
data/quizzes/
```

## MCP-сервер (`codequiz`)

В проект встроен stdio MCP-сервер [`mcp/server.php`](mcp/server.php), позволяющий ИИ-агенту (Antigravity и др.) генерировать вопросы/ответы и сохранять готовые тесты напрямую в CodeQuiz без `AI_API_KEY`.

Поддерживаемые инструменты MCP:

- `get_quiz_config` — возвращает список языков, уровней, число вопросов и шаблон промпта;
- `save_quiz` — валидирует (`QuizValidator`) и сохраняет тест из 20 вопросов в `data/quizzes/<id>.json`, возвращая ссылку `http://localhost:8080/quiz.php?id=<id>`;
- `list_quizzes` — список сохранённых через MCP тестов;
- `get_quiz` — чтение теста по `id`;
- `delete_quiz` — удаление теста по `id`.

Пример конфигурации `~/.gemini/config/mcp_config.json`:

```json
{
  "mcpServers": {
    "codequiz": {
      "command": "php",
      "args": ["/Volumes/CUSU256DOC/programming/testing_php/mcp/server.php"],
      "env": {
        "CODEQUIZ_BASE_URL": "http://localhost:8080"
      }
    }
  }
}
```
