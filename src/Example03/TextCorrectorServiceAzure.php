<?php

namespace PphWorkshop03;

use PphWorkshop03\Llm\ServiceAzure;
use PphWorkshop03\LlmInjectChecker\ServiceAzure as LlmInjectCheckerServiceAzure;

class TextCorrectorServiceAzure
{
    public function __construct(
        private ServiceAzure $_service,
        private LlmInjectCheckerServiceAzure $_injectCheckerService,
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
