<?php

namespace PphWorkshop03;

use PphWorkshop03\Llm\ServiceOllama;
use PphWorkshop03\LlmInjectChecker\ServiceOllama as LlmInjectCheckerServiceOllama;

class TextCorrectorServiceOllama
{
    public function __construct(
        private ServiceOllama $_service,
        private LlmInjectCheckerServiceOllama $_injectCheckerService,
    )
    {
    }

    public function getCorrectText(string $text): string
    {
        return $this->_service->correctText($this->_service->sanitizeInput($text, $this->_injectCheckerService));
    }

    public function getCorrectTextOnePrompt(string $text): string
    {
        return $this->_service->correctTextOnePrompt($this->_service->sanitizeInput($text, $this->_injectCheckerService));
    }


}
