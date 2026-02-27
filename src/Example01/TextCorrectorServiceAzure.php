<?php

namespace PphWorkshop01;

use PphWorkshop01\Llm\ServiceAzure;

class TextCorrectorServiceAzure
{
    public function __construct(private ServiceAzure $_service)
    {
    }

    public function getCorrectText(string $text): string
    {
        return $this->_service->correctText($text);
    }

    public function getCorrectTextOnePrompt(string $text): string
    {
        return $this->_service->correctTextOnePrompt($text);
    }
}
