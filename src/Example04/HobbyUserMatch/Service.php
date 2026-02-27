<?php declare(strict_types=1);

namespace PphWorkshop04\HobbyUserMatch;

abstract class Service {

    public const string SYSTEM_PROMPT = <<<'PROMPT'
            You are assistant to check if the user does have hobbies that match to the activity. You will always return
            true or false. If provided activity fits to the user data then return true, otherwise return false.

            Example of input:
            Activity data: There will be one activity
            User data: There will be full user description including CV data and his hobbies

            Example of output:
            true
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

abstract public function isMatch(string $input, int $maxTokens = 1024): string;
}
