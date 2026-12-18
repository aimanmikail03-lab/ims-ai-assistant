<?php
// ============================================================
// Public Insights Controller
// ============================================================

class PublicInsightsController {
    public function index() {
        $isLoggedIn = !empty($_SESSION['user_id']);
        
        $pageTitle = 'Insights — CENTEXS ITOP';
        require IMS_ROOT . '/views/public_insights.view.php';
    }
}
