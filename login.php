<?php
// ============================================================
// IMS v2 — Login Page (Front Controller)
// ============================================================
require_once __DIR__ . '/includes/security.php';
secureSessionStart();
define('IMS_ROOT', __DIR__);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/app/Controllers/AuthController.php';

$controller = new AuthController();
$controller->login();
