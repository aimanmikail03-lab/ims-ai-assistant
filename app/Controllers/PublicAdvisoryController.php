<?php
// ============================================================
// Public Advisory Controller
// ============================================================

class PublicAdvisoryController {
    public function index() {
        $isLoggedIn = !empty($_SESSION['user_id']);
        
        $pageTitle = 'Advisory — CENTEXS ITOP';
        require IMS_ROOT . '/views/public_advisory.view.php';
    }
}
