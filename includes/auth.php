<?php
// ============================================================
// IMS v2 — Auth helpers  |  includes/auth.php
// ============================================================
require_once __DIR__ . '/security.php';

function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) secureSessionStart();
    if (empty($_SESSION['user_id'])) {
        header('Location: /ims/login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        header('Location: /ims/portal/dashboard.php');
        exit;
    }
}

function requireParticipant(): void {
    requireLogin();
    if (($_SESSION['user_role'] ?? '') !== 'participant') {
        header('Location: /ims/index.php');
        exit;
    }
}

function isLoggedIn(): bool {
    if (session_status() === PHP_SESSION_NONE) secureSessionStart();
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function currentUserId(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function currentParticipantId(): int {
    return (int)($_SESSION['participant_id'] ?? 0);
}

function setFlash(string $type, string $msg): void {
    if (session_status() === PHP_SESSION_NONE) secureSessionStart();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
