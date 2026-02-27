<?php

namespace PphWorkshop02;

use PphWorkshop02\Llm\ServiceBedrock;

class TextCorrectorServiceBedrock
{
    public function __construct(private ServiceBedrock $_service)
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
