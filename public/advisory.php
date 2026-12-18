<?php
// ============================================================
// IMS v2 — Public Advisory (Front Controller)
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
session_start();

require_once IMS_ROOT . '/app/Controllers/PublicCoursesController.php';

$controller = new PublicCoursesController();
$controller->index('advisory');
