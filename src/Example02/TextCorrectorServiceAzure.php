<?php

namespace PphWorkshop02;

use PphWorkshop02\Llm\ServiceAzure;

class TextCorrectorServiceAzure
{
    public function __construct(private ServiceAzure $_service)
    {
    }

    public function getCorrectText(string $text): string
    {
        return $this->_service->correctText($this->_service->sanitizeInput($text));
    }

    public function getCorrectTextOnePrompt(string $text): string
    {
        return $this->_service->correctTextOnePrompt($this->_service->sanitizeInput($text));
    }
}
