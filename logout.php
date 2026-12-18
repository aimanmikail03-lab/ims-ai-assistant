<?php
// ============================================================
// IMS v2 — Logout  |  logout.php
// ============================================================
require_once __DIR__ . '/includes/security.php';
secureSessionStart();

// Clear all session data
$_SESSION = [];

// Delete the session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']);
}

// Destroy the session
session_destroy();

header('Location: /ims/login.php');
exit;
