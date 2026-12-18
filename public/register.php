<?php
// ============================================================
// IMS v2 — Public Self-Registration (Front Controller)
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
require_once IMS_ROOT . '/includes/db.php';

require_once IMS_ROOT . '/app/Controllers/RegisterController.php';

$controller = new RegisterController();
$controller->index();
