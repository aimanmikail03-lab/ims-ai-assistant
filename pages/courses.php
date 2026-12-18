<?php
// ============================================================
// IMS — Admin Courses (Front Controller)
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';

require_once IMS_ROOT . '/app/Controllers/AdminCoursesController.php';

$controller = new AdminCoursesController();
$controller->index();
