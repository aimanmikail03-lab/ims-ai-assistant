<?php
// ============================================================
// IMS v2 — Participant Dashboard (Front Controller)
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
require_once IMS_ROOT . '/includes/auth.php';
requireParticipant();
require_once IMS_ROOT . '/includes/db.php';

require_once IMS_ROOT . '/app/Controllers/PortalDashboardController.php';

$controller = new PortalDashboardController();
$controller->index();
