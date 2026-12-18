<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/ai/dispatch.php';

secureSessionStart();
sendSecurityHeaders();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

function ai_api_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    ai_api_json(['ok' => false, 'error' => 'method_not_allowed', 'message' => 'Use POST for assistant requests.'], 405);
}

if (empty($_SESSION['user_id'])) {
    ai_api_json(['ok' => false, 'error' => 'unauthenticated', 'message' => 'Your session has expired. Please sign in again.'], 401);
}
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    ai_api_json(['ok' => false, 'error' => 'forbidden', 'message' => 'The assistant is only available to administrators.'], 403);
}

$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!csrfTokenValid(is_string($csrfHeader) ? $csrfHeader : '')) {
    ai_api_json(['ok' => false, 'error' => 'csrf', 'message' => 'Your security token is missing or invalid. Please refresh the page and try again.'], 403);
}

$cfg = ai_config();
$rateKey = 'ai_chat_' . currentUserId();
if (!rateLimit($rateKey, max(1, (int)$cfg['rate_limit']), max(1, (int)$cfg['rate_window']))) {
    ai_api_json([
        'ok' => false,
        'error' => 'rate_limited',
        'message' => 'You are sending requests too quickly. Please wait a moment and try again.',
        'blocks' => [['type' => 'notice', 'kind' => 'warning', 'title' => 'Please slow down', 'text' => 'You are sending requests too quickly. Please wait a moment and try again.']],
    ], 429);
}

$raw = file_get_contents('php://input');
$body = json_decode((string)$raw, true);
if (!is_array($body)) {
    ai_api_json(['ok' => false, 'error' => 'bad_request', 'message' => 'Request body must be valid JSON.'], 400);
}

$action = isset($body['action']) && is_string($body['action']) ? trim($body['action']) : '';
$userId = currentUserId();

try {
    $db = getDB();
    if ($action === 'message') {
        $message = isset($body['message']) && is_string($body['message']) ? trim($body['message']) : '';
        if ($message === '') {
            ai_api_json(['ok' => false, 'error' => 'empty_message', 'message' => 'Please type a message first.'], 400);
        }
        $result = ai_handle_message($db, $message, $userId);
        if (empty($result['ok'])) {
            http_response_code(($result['error'] ?? '') === 'unavailable' ? 503 : 502);
            ai_api_json($result);
        }
        ai_api_json($result);
    }

    if ($action === 'confirm' || $action === 'cancel') {
        $token = isset($body['token']) && is_string($body['token']) ? strtolower(trim($body['token'])) : '';
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            ai_api_json(['ok' => false, 'error' => 'invalid_token', 'message' => 'That confirmation is not valid.'], 400);
        }
        $result = $action === 'confirm'
            ? ai_confirm_pending($db, $token, $userId)
            : ai_cancel_pending($db, $token, $userId);
        ai_api_json($result);
    }

    ai_api_json(['ok' => false, 'error' => 'invalid_action', 'message' => 'Unknown assistant action.'], 400);
} catch (Throwable $e) {
    error_log('IMS AI endpoint error: ' . $e->getMessage());
    if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'server_error',
        'message' => 'Something went wrong while handling the assistant request. Please try again.',
        'blocks' => [['type' => 'notice', 'kind' => 'error', 'title' => 'Assistant error', 'text' => 'Something went wrong while handling the request. Please try again.']],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
