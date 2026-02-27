<?php declare(strict_types=1);

namespace PphWorkshop06\Llm;

abstract class Service {

    public const string SYSTEM_PROMPT = <<<'PROMPT'
            You are an assistant to improve the user's query into vector search. You will get the user's query which
             you have to improve by similar, synonymous or related words. You will return the improved query which will
             be used for search in the AWS bedrock knowledge base.
            PROMPT;

//    public const string SYSTEM_PROMPT = <<<'PROMPT'
//            You are an assistant to improve the user's query into vector search. You will get the user's query which
//             you have to improve by similar, synonymous or related words. You will return the improved query which will
//             be used for search in the AWS bedrock knowledge base. Do not add any explanations to the query, prefix
//             or suffix.
//            PROMPT;

    public const string SYSTEM_PROMPT_ALTERNATIVE = <<<'PROMPT'
            You are an assistant to improve the user's query into vector search. You will get the user's query which
             you have to improve by similar, synonymous or related words. You will return the improved query which will
             be used for search in the AWS bedrock knowledge base. Do not add any explanations to the query, prefix
             or suffix.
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

abstract public function getImprovedMessage(string $input, int $maxTokens = 1024): string;
}
