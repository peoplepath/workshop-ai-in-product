<?php

namespace PphWorkshop03;

use PphWorkshop03\Llm\ServiceBedrock;
use PphWorkshop03\LlmInjectChecker\ServiceBedrock as LmmInjectCheckerServiceBedrock;

class TextCorrectorServiceBedrock
{
    public function __construct(
        private ServiceBedrock $_service,
        private LmmInjectCheckerServiceBedrock $_injectCheckerService)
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
