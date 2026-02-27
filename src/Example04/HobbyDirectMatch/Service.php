<?php declare(strict_types=1);

namespace PphWorkshop04\HobbyDirectMatch;

abstract class Service {

    public const string SYSTEM_PROMPT = <<<'PROMPT'
            You are a hobbies  matcher assistant. You have to find all hobbies with have to match to the activity from
             the activity and match them with the user. You will always return valid json array where will be matched
             hobbies and not-matched hobbies.
             
             Example of input:
             Activity data: there will be some data about activity
             User data: there will be some data about user
             
             Example of output:
             {"matchedHobbies": ["sports", "music"], "notMatchedHobbies": ["reading"]}
            PROMPT;
//    public const string SYSTEM_PROMPT = <<<'PROMPT'
//            You are a hobbies  matcher assistant. You have to find all hobbies with have to match to the activity from
//             the activity and match them with the user. You will always return valid json array where will be matched
//             hobbies and not-matched hobbies. Do not prepend or append anything to the output.
//
//             Example of input:
//             Activity data: there will be some data about activity
//             User data: there will be some data about user
//
//             Example of output:
//             {"matchedHobbies": ["sports", "music"], "notMatchedHobbies": ["reading"]}
//            PROMPT;

    public const string SYSTEM_PROMPT_ALTERNATIVE = <<<'PROMPT'
            You are a hobbies  matcher assistant. You have to find all hobbies with have to match to the activity from
             the activity and match them with the user. You will always return valid json array where will be matched
             hobbies and not-matched hobbies. Do not prepend or append anything to the output.

             Example of input:
             Activity data: there will be some data about activity
             User data: there will be some data about user

             Example of output:
             {"matchedHobbies": ["sports", "music"], "notMatchedHobbies": ["reading"]}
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

abstract public function getMatchedData(string $input, int $maxTokens = 1024): string;
}
