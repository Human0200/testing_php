<?php

declare(strict_types=1);

final class PromptBuilder
{
    public static function build(string $language, string $level, string $topic, int $questionCount = 20): string
    {
        $templatePath = dirname(__DIR__) . '/prompts/generate_test.md';
        $template = is_file($templatePath)
            ? (string) file_get_contents($templatePath)
            : self::fallbackTemplate();

        $topic = trim($topic) !== '' ? trim($topic) : 'общие основы языка';

        $prompt = str_replace(
            ['{{LANGUAGE}}', '{{LEVEL}}', '{{TOPIC}}'],
            [$language, $level, $topic],
            $template
        );

        // Reinforce count in case template is edited
        $prompt .= "\n\nИтого нужно ровно {$questionCount} вопросов в массиве questions.";

        return $prompt;
    }

    private static function fallbackTemplate(): string
    {
        return <<<'TXT'
Ты — эксперт по языкам программирования. Сгенерируй ровно 20 вопросов по {{LANGUAGE}}.
Уровень: {{LEVEL}}. Тема: {{TOPIC}}.
Язык формулировок: русский. Верни только JSON по схеме:
{"meta":{"language":"","level":"","topic":"","question_count":20},"questions":[{"id":"q1","type":"single","question":"","options":[{"id":"a","text":""},{"id":"b","text":""},{"id":"c","text":""},{"id":"d","text":""}],"correct_option_id":"a","explanation":""}]}
TXT;
    }
}
