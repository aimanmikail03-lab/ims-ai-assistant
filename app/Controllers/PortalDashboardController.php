<?php
// ============================================================
// Portal Dashboard Controller
// ============================================================

class PortalDashboardController {
    public function index() {
        $pid = currentParticipantId();
        $db  = getDB();

        // Participant profile
        $profile = $db->prepare("SELECT * FROM participants WHERE id=?");
        $profile->execute([$pid]); 
        $profile = $profile->fetch();

        // Stats
        $totalRegs  = $db->prepare("SELECT COUNT(*) FROM registrations WHERE participant_id=?");
        $totalRegs->execute([$pid]); 
        $totalRegs = $totalRegs->fetchColumn();

        $confirmed  = $db->prepare("SELECT COUNT(*) FROM registrations WHERE participant_id=? AND status='Confirmed'");
        $confirmed->execute([$pid]); 
        $confirmed = $confirmed->fetchColumn();

        $certs      = $db->prepare("SELECT COUNT(*) FROM enrolments e JOIN registrations r ON r.id=e.registration_id WHERE r.participant_id=? AND e.cert_issued=1");
        $certs->execute([$pid]); 
        $certs = $certs->fetchColumn();

        $passed     = $db->prepare("SELECT COUNT(*) FROM enrolments e JOIN registrations r ON r.id=e.registration_id WHERE r.participant_id=? AND e.result='Pass'");
        $passed->execute([$pid]); 
        $passed = $passed->fetchColumn();

        // Recent registrations
        $recent = $db->prepare("
            SELECT r.reg_no, r.intake_date, r.status, r.payment_status,
                   c.title AS course_title, c.code AS course_code,
                   e.result, e.cert_issued, e.cert_no
            FROM registrations r
            JOIN courses c ON c.id=r.course_id
            LEFT JOIN enrolments e ON e.registration_id=r.id
            WHERE r.participant_id=?
            ORDER BY r.registered_at DESC LIMIT 5
        ");
        $recent->execute([$pid]); 
        $recent = $recent->fetchAll();

        // Upcoming courses
        $upcoming = $db->prepare("
            SELECT r.intake_date, c.title, c.code, c.duration, c.duration_unit
            FROM registrations r JOIN courses c ON c.id=r.course_id
            WHERE r.participant_id=? AND r.intake_date >= date('now') AND r.status='Confirmed'
            ORDER BY r.intake_date LIMIT 3
        ");
        $upcoming->execute([$pid]); 
        $upcoming = $upcoming->fetchAll();

        // Available evaluations (passed courses without submitted eval)
        $pendingEvals = $db->prepare("
            SELECT c.title, c.code, r.id AS reg_id, r.course_id
            FROM registrations r JOIN courses c ON c.id=r.course_id
            JOIN enrolments e ON e.registration_id=r.id
            LEFT JOIN evaluations ev ON ev.registration_id=r.id
            WHERE r.participant_id=? AND e.result='Pass' AND ev.id IS NULL
            LIMIT 3
        ");
        $pendingEvals->execute([$pid]); 
        $pendingEvals = $pendingEvals->fetchAll();

        // Top / popular courses
        $topCourses = $db->query("
            SELECT c.id, c.code, c.title, c.category, c.fee, c.duration, c.duration_unit,
                   c.description, COUNT(r.id) AS reg_count
            FROM courses c
            LEFT JOIN registrations r ON r.course_id=c.id
            WHERE c.status='Active'
            GROUP BY c.id
            ORDER BY reg_count DESC, c.title ASC
            LIMIT 4
        ");
        $topCourses = $topCourses->fetchAll();

        // Overall completion rate
        $totalReg = $db->prepare("SELECT COUNT(*) FROM registrations WHERE participant_id=?");
        $totalReg->execute([$pid]);
        $totalReg = $totalReg->fetchColumn();

        $passedCount = $db->prepare("
            SELECT COUNT(*) FROM enrolments e
            JOIN registrations r ON r.id=e.registration_id
            WHERE r.participant_id=? AND e.result='Pass'
        ");
        $passedCount->execute([$pid]);
        $passedCount = $passedCount->fetchColumn();

        $completionRate = $totalReg > 0 ? round(($passedCount / $totalReg) * 100) : 0;

        $pageTitle = 'My Dashboard';
        require IMS_ROOT . '/views/portal_dashboard.view.php';
    }
}
