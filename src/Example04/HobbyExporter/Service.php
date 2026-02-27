<?php declare(strict_types=1);

namespace PphWorkshop04\HobbyExporter;

abstract class Service {

    public const string SYSTEM_PROMPT = <<<'PROMPT'
            You are a hobbies exporter assistant. You have to find all hobbies with have to match to the activity from
             the database. You always will return the result as a hobby name each per one row. Do not add any prefix
             or suffix or additional data.

            Example of input:
            There will be some description of activity

            Example of output:
            sports
            music
            reading
            PROMPT;

    private static ?string $promptOverride = null;

    public static function setSystemPrompt(?string $prompt): void
    {
        self::$promptOverride = $prompt;
    }

    protected function getSystemPrompt(): string
    {
        return self::$promptOverride ?? self::SYSTEM_PROMPT;
    }

abstract public function getHobbyData(string $input, int $maxTokens = 1024): string;
}
