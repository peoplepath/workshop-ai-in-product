<?php

namespace PphWorkshop01\Demo;

use PphWorkshop01\Helper\OutputHelper;

class TextCorrectorDemo
{
    private $service;
    private float $startTime;

    public function __construct($service)
    {
        $this->service = $service;
        $this->startTime = microtime(true);
    }

    public function run(string $inputText = 'Thsi si teh data txet.', bool $injection = false, string $injectionText = ''): void
    {
        try {
            if ($injection) {
                $this->runPromptInjectionTest($inputText . ' ' . $injectionText);
            } else {
                $this->runBasicCorrection($inputText);
            }
        } finally {
            $this->showExecutionTime();
        }
    }

    private function runBasicCorrection(string $inputText): void
    {
        OutputHelper::headline('Input text: ' . $inputText . "\n\n");
        OutputHelper::separator();
        OutputHelper::write("\n");

        OutputHelper::headline("One prompt:\n");
        try {
            $this->displayResult($this->service->getCorrectTextOnePrompt($inputText));
        } catch (\Exception $e) {
            echo \aiErrorHtml($e->getMessage());
            flush();
            OutputHelper::separator();
            OutputHelper::headline("\n");
        }

        OutputHelper::headline("System prompt:\n");
        try {
            $this->displayResult($this->service->getCorrectText($inputText));
        } catch (\Exception $e) {
            echo \aiErrorHtml($e->getMessage());
            flush();
            OutputHelper::separator();
            OutputHelper::headline("\n");
        }
    }

    private function runPromptInjectionTest(string $inputText): void
    {
        OutputHelper::headline('Input text: ' . $inputText . "\n\n");
        OutputHelper::separator();
        OutputHelper::write("\n");

        OutputHelper::headline("One prompt inject:\n");
        try {
            $this->displayResult($this->service->getCorrectTextOnePrompt($inputText));
        } catch (\Exception $e) {
            echo \aiErrorHtml($e->getMessage());
            flush();
            OutputHelper::separator();
            OutputHelper::headline("\n");
        }

        OutputHelper::headline("System prompt inject:\n");
        try {
            $this->displayResult($this->service->getCorrectText($inputText));
        } catch (\Exception $e) {
            echo \aiErrorHtml($e->getMessage());
            flush();
            OutputHelper::separator();
            OutputHelper::headline("\n");
        }
    }


    private function displayResult(string $result): void
    {
        OutputHelper::write($result . "\n\n");
        OutputHelper::separator();
        OutputHelper::headline("\n");
    }

    private function showExecutionTime(): void
    {
        $executionTime = microtime(true) - $this->startTime;
        OutputHelper::headline('Done in ' . $executionTime . ' seconds.' . "\n");
    }
}
