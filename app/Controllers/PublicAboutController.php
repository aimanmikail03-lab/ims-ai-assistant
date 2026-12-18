<?php
// ============================================================
// Public About Controller
// ============================================================

class PublicAboutController {
    public function index() {
        $isLoggedIn = !empty($_SESSION['user_id']);
        
        $pageTitle = 'About ITOP — CENTEXS';
        require IMS_ROOT . '/views/public_about.view.php';
    }
}
