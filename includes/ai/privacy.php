<?php
require_once __DIR__ . '/config.php';

function maskIc(?string $ic): string {
    $ic = trim((string)$ic);
    if ($ic === '') return '';
    if (preg_match('/^\d{6}-\d{2}-(\d{4})$/', $ic, $m)) return '******-**-' . $m[1];
    $digits = preg_replace('/\D/', '', $ic);
    if ($digits === '') return '****';
    return strlen($digits) > 4 ? '****' . substr($digits, -4) : '****';
}

function ai_redact(string $text): string {
    $cfg = ai_config();
    $key = (string)($cfg['api_key'] ?? '');
    if ($key !== '' && strlen($key) >= 8) {
        $text = str_replace($key, '[redacted]', $text);
    }
    return $text;
}

function ai_sanitize_model_text(string $text, int $max = 900): string {
    $text = preg_replace('/<tool_call>.*?<\/tool_call>/is', '', $text);
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
    $text = ai_redact((string)$text);
    $text = trim($text);
    if (function_exists('mb_substr')) {
        if (mb_strlen($text) > $max) $text = rtrim(mb_substr($text, 0, $max)) . '...';
    } elseif (strlen($text) > $max) {
        $text = rtrim(substr($text, 0, $max)) . '...';
    }
    return $text;
}

function ai_compact_json($value, int $max = 300): string {
    $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) return '{}';
    if (strlen($json) > $max) $json = substr($json, 0, $max) . '...';
    return $json;
}
