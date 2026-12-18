<?php
// ============================================================
// Admin Dashboard Controller
// ============================================================

class DashboardController {
    public function index() {
        $db = getDB();

        // ── Handle POST actions ──────────────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrfValidate();
            $action = $_POST['action'] ?? '';

            if ($action === 'add_upcoming') {
                $courseId   = (int)($_POST['course_id'] ?? 0);
                $intakeDate = trim($_POST['intake_date'] ?? '');
                if ($courseId > 0 && $intakeDate !== '') {
                    $dup = $db->prepare("SELECT COUNT(*) FROM upcoming_intakes WHERE course_id=? AND intake_date=?");
                    $dup->execute([$courseId, $intakeDate]);
                    if ($dup->fetchColumn() == 0) {
                        $db->prepare("INSERT INTO upcoming_intakes (course_id,intake_date) VALUES (?,?)")->execute([$courseId, $intakeDate]);
                        $_SESSION['flash'] = ['type'=>'success','msg'=>'Upcoming intake added.'];
                        logActivity('ADD_UPCOMING', 'upcoming_intakes', $db->lastInsertId());
                    } else {
                        $_SESSION['flash'] = ['type'=>'warning','msg'=>'This intake already exists.'];
                    }
                }
            } elseif ($action === 'delete_upcoming') {
                $courseId   = (int)($_POST['course_id'] ?? 0);
                $intakeDate = trim($_POST['intake_date'] ?? '');
                if ($courseId > 0 && $intakeDate !== '') {
                    $db->prepare("DELETE FROM upcoming_intakes WHERE course_id=? AND intake_date=?")->execute([$courseId, $intakeDate]);
                    $db->prepare("INSERT OR IGNORE INTO archived_intakes (course_id,intake_date) VALUES (?,?)")->execute([$courseId, $intakeDate]);
                    $_SESSION['flash'] = ['type'=>'success','msg'=>'Upcoming intake removed.'];
                    logActivity('DELETE_UPCOMING', 'upcoming_intakes', $courseId, $intakeDate);
                }
            }
            header('Location: /ims/index.php');
            exit;
        }

        // ── KPI queries ──────────────────────────────────────────────
        $totalCourses      = $db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
        $totalParticipants = $db->query("SELECT COUNT(*) FROM participants")->fetchColumn();
        $totalRegistrations= $db->query("SELECT COUNT(*) FROM registrations")->fetchColumn();
        $totalEnrolments   = $db->query("SELECT COUNT(*) FROM enrolments")->fetchColumn();
        $pendingReg        = $db->query("SELECT COUNT(*) FROM registrations WHERE status='Registered'")->fetchColumn();
        $passCount         = $db->query("SELECT COUNT(*) FROM enrolments WHERE result='Pass'")->fetchColumn();
        $certIssued        = $db->query("SELECT COUNT(*) FROM enrolments WHERE cert_issued=1")->fetchColumn();
        $totalRevenue      = $db->query("SELECT SUM(amount_paid) FROM registrations")->fetchColumn() ?? 0;

        $passRate = $totalEnrolments > 0 ? round(($passCount / $totalEnrolments) * 100, 1) : 0;

        // ── Participant Statistics ───────────────────────────────────

        // Today's registrations
        $todayParticipants = $db->query("
            SELECT COUNT(*)
            FROM registrations
            WHERE date(registered_at) = date('now','localtime')
            AND status = 'Registered'
        ")->fetchColumn();

        // This week's registrations
        $weeklyParticipants = $db->query("
            SELECT COUNT(*)
            FROM registrations
            WHERE date(registered_at)
                BETWEEN date('now','localtime','-6 days') AND date('now','localtime')
            AND status = 'Registered'
        ")->fetchColumn();

        // ADGEA participants
        $adgeaParticipants = $db->query("
            SELECT COUNT(DISTINCT r.participant_id)
            FROM registrations r
            JOIN courses c ON c.id = r.course_id
            WHERE c.academy='ADGEA'
        ")->fetchColumn();

        // Participants by company
        $companyStats = $db->query("
            SELECT
                COALESCE(NULLIF(TRIM(p.organization),''),'Unknown') AS organization,
                COUNT(DISTINCT r.participant_id) AS total
            FROM registrations r
            JOIN participants p
                ON p.id = r.participant_id
            WHERE r.status = 'Registered'
            GROUP BY p.organization
            ORDER BY total DESC
        ")->fetchAll();

        // ── Monthly registration trend (last 12 months) ────────────
        $trend = $db->query("
            SELECT strftime('%Y-%m', intake_date) AS month, COUNT(*) AS cnt
            FROM registrations
            WHERE intake_date >= date('now','-12 months')
            GROUP BY month ORDER BY month
        ")->fetchAll();
        $trendLabels = array_column($trend, 'month');
        $trendData   = array_column($trend, 'cnt');

        // ── Enrolments by course (top 6) ───────────────────────────
        $byCourse = $db->query("
            SELECT c.title, COUNT(e.id) AS cnt
            FROM enrolments e
            JOIN registrations r ON r.id = e.registration_id
            JOIN courses c ON c.id = r.course_id
            GROUP BY c.id ORDER BY cnt DESC LIMIT 6
        ")->fetchAll();

        // ── Sector breakdown ────────────────────────────────────────
        $sectors = $db->query("
            SELECT p.sector, COUNT(DISTINCT r.participant_id) AS cnt
            FROM registrations r
            JOIN participants p ON p.id = r.participant_id
            GROUP BY p.sector ORDER BY cnt DESC
        ")->fetchAll();

        // ── Result breakdown ────────────────────────────────────────
        $results = $db->query("
            SELECT result, COUNT(*) AS cnt FROM enrolments GROUP BY result
        ")->fetchAll();

        // ── Recent registrations ─────────────────────────────────────
        $recentRegs = $db->query("
            SELECT r.reg_no, p.full_name, c.title AS course, r.intake_date, r.status, r.payment_status
            FROM registrations r
            JOIN participants p ON p.id = r.participant_id
            JOIN courses c ON c.id = r.course_id
            ORDER BY r.registered_at DESC LIMIT 8
        ")->fetchAll();

        // ── Upcoming intakes (admin-created + from registrations) ───
        $upcoming = $db->query("
            SELECT * FROM (
                SELECT c.code, c.title, c.id AS course_id, u.intake_date,
                    (SELECT COUNT(*) FROM registrations r WHERE r.course_id=u.course_id AND r.intake_date=u.intake_date) AS enrolled
                FROM upcoming_intakes u
                JOIN courses c ON c.id=u.course_id
                LEFT JOIN archived_intakes ai ON ai.course_id=u.course_id AND ai.intake_date=u.intake_date
                WHERE u.intake_date >= date('now') AND ai.id IS NULL
                UNION ALL
                SELECT c.code, c.title, c.id AS course_id, r.intake_date, COUNT(r.id) AS enrolled
                FROM registrations r
                JOIN courses c ON c.id=r.course_id
                LEFT JOIN archived_intakes ai ON ai.course_id=r.course_id AND ai.intake_date=r.intake_date
                WHERE r.intake_date >= date('now')
                    AND ai.id IS NULL
                    AND NOT EXISTS (
                        SELECT 1 FROM upcoming_intakes u2 WHERE u2.course_id=r.course_id AND u2.intake_date=r.intake_date
                    )
                GROUP BY r.course_id, r.intake_date
            )
            ORDER BY intake_date LIMIT 5
        ")->fetchAll();

        // ── All active courses (for dropdown) ───────────────────────
        $allCourses = $db->query("SELECT id, code, title FROM courses WHERE status='Active' ORDER BY code")->fetchAll();

        // ── Top courses by enrollment ───────────────────────────────
        $topCourses = $db->query("
            SELECT c.code, c.title, COUNT(r.id) AS enrolled
            FROM courses c
            LEFT JOIN registrations r ON r.course_id=c.id
            WHERE c.status='Active'
            GROUP BY c.id
            ORDER BY enrolled DESC LIMIT 4
        ")->fetchAll();

        // ── Pending tasks ──────────────────────────────────────────
        $pendingConfirms = $db->query("SELECT COUNT(*) FROM registrations WHERE status='Registered'")->fetchColumn();
        $pendingEvals    = $db->query("SELECT COUNT(*) FROM evaluations")->fetchColumn();
        $todayIntakes    = $db->query("SELECT COUNT(*) FROM registrations WHERE intake_date=date('now')")->fetchColumn();

        // encode for JS
        $jsMonths  = json_encode($trendLabels);
        $jsMonthV  = json_encode($trendData);
        $jsCourse  = json_encode(array_column($byCourse, 'title'));
        $jsCourseV = json_encode(array_column($byCourse, 'cnt'));
        $jsSector  = json_encode(array_column($sectors, 'sector'));
        $jsSectorV = json_encode(array_column($sectors, 'cnt'));
        $jsResult  = json_encode(array_column($results, 'result'));
        $jsCompany  = json_encode(array_column($companyStats, 'organization'));
        $jsCompanyV = json_encode(array_column($companyStats, 'total'));
        $jsResultV = json_encode(array_column($results, 'cnt'));

        $pageTitle = 'Dashboard';
        require IMS_ROOT . '/views/dashboard.view.php';
    }
}
