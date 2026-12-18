<?php
// ============================================================
// IMS v2 — Public Course Listing (Front Controller)
// ============================================================
session_start();
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/db.php';

require_once IMS_ROOT . '/app/Controllers/PublicCoursesController.php';

$controller = new PublicCoursesController();
$controller->index();
