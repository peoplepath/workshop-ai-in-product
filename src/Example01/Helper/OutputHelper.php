<?php

namespace PphWorkshop01\Helper;

class OutputHelper
{
    public static function write(string $text, bool $headline = false): void
    {
        if (PHP_SAPI === 'cli') {
            if ($headline) {
                echo "\033[1m" . $text . "\033[0m";
            } else {
                echo $text;
            }
            flush();
            return;
        }

        $cleanText = trim($text, "\n");
        if ($cleanText === '') {
            return;
        }

        if ($headline) {
            echo '<div class="output-section headline">' . nl2br(htmlspecialchars($cleanText)) . '</div>';
        } else {
            echo \aiDebugHtml($cleanText);
        }
        flush();
    }

    public static function headline(string $text): void
    {
        self::write($text, true);
    }

    public static function separator(string $char = '-', int $length = 14): void
    {
        if (PHP_SAPI === 'cli') {
            self::write(str_repeat($char, $length) . "\n");
        } else {
            echo '<div class="separator"></div>';
        }
    }
}
