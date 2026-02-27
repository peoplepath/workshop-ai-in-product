<?php

namespace PphWorkshop01;

use PphWorkshop01\Llm\ServiceOllama;

class TextCorrectorServiceOllama
{
    public function __construct(private ServiceOllama $_service)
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
