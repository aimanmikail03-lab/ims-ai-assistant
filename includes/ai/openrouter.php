<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/privacy.php';

function ai_openrouter_models(): array {
    $cfg = ai_config();
    $models = array_merge([(string)($cfg['model'] ?? 'openrouter/free')], (array)($cfg['fallbacks'] ?? []));
    $out = [];
    foreach ($models as $m) {
        $m = trim((string)$m);
        if ($m !== '' && !in_array($m, $out, true)) $out[] = $m;
    }
    return $out;
}

function ai_openrouter_request(array $cfg, array $payload): array {
    $ch = curl_init(rtrim((string)$cfg['base_url'], '/') . '/chat/completions');
    $headers = [
        'Authorization: Bearer ' . (string)$cfg['api_key'],
        'Content-Type: application/json',
        'Accept: application/json',
        'HTTP-Referer: ' . (string)($cfg['referer'] ?? 'http://localhost/ims'),
        'X-Title: ' . (string)($cfg['app_title'] ?? 'IMS AI Assistant'),
    ];
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => (int)($cfg['timeout'] ?? 60),
        CURLOPT_CONNECTTIMEOUT => (int)($cfg['connect_timeout'] ?? 10),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($raw === false || $errno !== 0) {
        return ['ok' => false, 'http_status' => 0, 'error' => 'network_error', 'retryable' => true];
    }
    $data = json_decode((string)$raw, true);
    if ($status !== 200) {
        $retryable = in_array($status, [404, 408, 409, 429, 500, 502, 503, 504], true);
        $code = $status === 401 || $status === 403 ? 'auth_error' : 'http_error';
        return ['ok' => false, 'http_status' => $status, 'error' => $code, 'retryable' => $retryable];
    }
    if (!is_array($data) || empty($data['choices'][0]['message']) || !is_array($data['choices'][0]['message'])) {
        return ['ok' => false, 'http_status' => $status, 'error' => 'empty_response', 'retryable' => true];
    }
    $message = $data['choices'][0]['message'];
    $hasContent = is_string($message['content'] ?? null) && trim($message['content']) !== '';
    $hasTools = !empty($message['tool_calls']) && is_array($message['tool_calls']);
    if (!$hasContent && !$hasTools) {
        return ['ok' => false, 'http_status' => $status, 'error' => 'empty_response', 'retryable' => true];
    }
    return [
        'ok' => true,
        'http_status' => $status,
        'message' => $message,
        'model_used' => (string)($data['model'] ?? $payload['model'] ?? ''),
    ];
}

function ai_openrouter_chat(array $messages, array $tools): array {
    $cfg = ai_config();
    if (empty($cfg['api_key']) || !is_string($cfg['api_key'])) {
        return ['ok' => false, 'error' => 'missing_api_key', 'error_message' => 'Assistant API key is not configured.'];
    }
    $models = ai_openrouter_models();
    $last = ['ok' => false, 'error' => 'unavailable'];
    foreach ($models as $model) {
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'tools' => $tools,
            'tool_choice' => 'auto',
            'temperature' => (float)($cfg['temperature'] ?? 0.2),
        ];
        $res = ai_openrouter_request($cfg, $payload);
        if (!empty($res['ok'])) {
            return $res;
        }
        $last = $res;
        if (($res['error'] ?? '') === 'auth_error') break;
        if (empty($res['retryable'])) break;
    }
    error_log('IMS AI: OpenRouter unavailable (' . ($last['error'] ?? 'unknown') . ', status ' . ($last['http_status'] ?? 0) . ')');
    return ['ok' => false, 'error' => 'unavailable', 'error_message' => 'Assistant is unavailable right now.'];
}
