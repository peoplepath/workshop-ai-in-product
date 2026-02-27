<?php

namespace PphWorkshop01;

use PphWorkshop01\Llm\ServiceBedrock;

class TextCorrectorServiceBedrock
{
    public function __construct(private ServiceBedrock $_service)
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
