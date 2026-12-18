<?php
// ============================================================
// IMS v2 — Admin Dashboard (Front Controller)
// ============================================================
session_start();
define('IMS_ROOT', __DIR__);
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';

require_once IMS_ROOT . '/app/Controllers/DashboardController.php';

$controller = new DashboardController();
$controller->index();
