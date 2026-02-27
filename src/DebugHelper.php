<?php

/**
 * Global debug registry for AI API responses.
 * Stores the last raw API response for display in debug tooltips.
 */
class DebugRegistry
{
    private static array $lastData = [];

    public static function set(array $data): void
    {
        self::$lastData = $data;
    }

    public static function get(): array
    {
        return self::$lastData;
    }

    public static function clear(): void
    {
        self::$lastData = [];
    }
}

/**
 * Returns the debug icon + hover panel HTML (to embed inside an existing result-box).
 * Returns empty string in CLI mode or when no debug data is available.
 */
function aiDebugInlineHtml(): string
{
    if (PHP_SAPI === 'cli') {
        return '';
    }
    $data = DebugRegistry::get();
    if (empty($data)) {
        return '';
    }
    $json = htmlspecialchars(
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ENT_QUOTES
    );
    return '<div class="ai-debug-wrapper">'
         . '<span class="ai-debug-btn" title="Zobrazit raw API response">🔍</span>'
         . '<div class="ai-debug-panel">'
         . '<div class="ai-debug-header">🤖 Raw API Response</div>'
         . '<pre class="ai-debug-pre">' . $json . '</pre>'
         . '</div>'
         . '</div>';
}

/**
 * Returns a full result-box div containing the AI response text and debug icon.
 *
 * @param string $text       The response text (will be htmlspecialchars'd and nl2br'd).
 * @param string $extraClass Optional extra CSS class(es) for the result-box (e.g. 'success').
 */
function aiDebugHtml(string $text, string $extraClass = ''): string
{
    if (PHP_SAPI === 'cli') {
        return $text;
    }
    $boxClass = trim('result-box ' . $extraClass);
    $textHtml = nl2br(htmlspecialchars($text));
    return '<div class="' . $boxClass . '">' . $textHtml . aiDebugInlineHtml() . '</div>';
}

/**
 * Returns a result-box.error div with the error message and a debug icon that always
 * shows formatted error details on hover.
 *
 * Builds debug data from:
 *  - DebugRegistry (set by the service layer before re-throwing)
 *  - Any JSON found embedded in the error message (e.g. Azure "Full response body: {...}")
 *  - The full error message itself as a fallback
 *
 * @param string $message The error message (will be htmlspecialchars'd).
 */
function aiErrorHtml(string $message): string
{
    if (PHP_SAPI === 'cli') {
        return $message;
    }

    $data = DebugRegistry::get();

    // Try to extract embedded JSON from the error message (e.g. Azure response body).
    if (preg_match('/Full response body:\s*(\{.*\})/s', $message, $matches)) {
        $parsed = json_decode($matches[1], true);
        if ($parsed) {
            $data['_api_error_body'] = $parsed;
        }
    }

    // Always include the full error message so nothing gets lost.
    if (empty($data)) {
        $data = ['_error' => $message];
    } else {
        $data['_error_message'] = $message;
    }

    $json = htmlspecialchars(
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ENT_QUOTES
    );

    $debugHtml = '<div class="ai-debug-wrapper">'
               . '<span class="ai-debug-btn" title="Zobrazit error details">🔍</span>'
               . '<div class="ai-debug-panel">'
               . '<div class="ai-debug-header">⚠️ Error Details</div>'
               . '<pre class="ai-debug-pre">' . $json . '</pre>'
               . '</div>'
               . '</div>';

    return '<div class="result-box error"><strong>❌ Error:</strong> '
         . htmlspecialchars($message)
         . $debugHtml
         . '</div>';
}
