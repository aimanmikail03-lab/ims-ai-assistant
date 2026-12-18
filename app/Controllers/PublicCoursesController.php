<?php
// ============================================================
// Public Courses Controller
// ============================================================

require_once IMS_ROOT . '/includes/db.php';

class PublicCoursesController {
    public function index($activeSection = 'courses') {
        $db = getDB();
        $search  = trim($_GET['q'] ?? '');
        $catFilter = $_GET['cat'] ?? '';
        $p = max(1, (int)($_GET['p'] ?? 1));

        $where = ["status='Active'"]; 
        $params = [];
        if ($search) { 
            $where[] = "(title LIKE ? OR code LIKE ?)"; 
            $params[] = "%$search%"; 
            $params[] = "%$search%"; 
        }
        if ($catFilter) { 
            $where[] = "category=?"; 
            $params[] = $catFilter; 
        }
        $whereStr = implode(' AND ', $where);

        $perPage = 6;
        $offset = ($p - 1) * $perPage;
        $total = $db->prepare("SELECT COUNT(*) FROM courses WHERE $whereStr");
        $total->execute($params);
        $total = $total->fetchColumn();
        $pages = ceil($total / $perPage);

        $stmt = $db->prepare("SELECT * FROM courses WHERE $whereStr ORDER BY year DESC, code LIMIT $perPage OFFSET $offset");
        $stmt->execute($params);
        $courses = $stmt->fetchAll();
        
        $categories = $db->query("SELECT DISTINCT category FROM courses WHERE status='Active' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
        
        // Top courses (most enrolled)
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

        // Upcoming events (intakes this month and next)
        $upcomingEvents = $db->query("
            SELECT c.code, c.title, c.category, c.duration, c.duration_unit,
                   min_intake.intake_date, min_intake.enrolled, c.capacity,
                   c.id AS course_id
            FROM (
                SELECT course_id, MIN(intake_date) AS intake_date,
                       SUM(enrolled) AS enrolled
                FROM (
                    SELECT r.course_id, MIN(r.intake_date) AS intake_date,
                           COUNT(r.id) AS enrolled
                    FROM registrations r
                    WHERE r.intake_date >= date('now')
                      AND r.intake_date < date('now', '+60 days')
                    GROUP BY r.course_id
                    UNION ALL
                    SELECT u.course_id, u.intake_date, 0 AS enrolled
                    FROM upcoming_intakes u
                    WHERE u.intake_date >= date('now')
                      AND u.intake_date < date('now', '+60 days')
                )
                GROUP BY course_id
            ) min_intake
            JOIN courses c ON c.id = min_intake.course_id
            WHERE c.status='Active'
            ORDER BY min_intake.intake_date ASC
            LIMIT 6
        ");
        $upcomingEvents = $upcomingEvents->fetchAll();
        
        $isLoggedIn = !empty($_SESSION['user_id']);
        $activeSection = $activeSection ?: 'courses';

        if (($_GET['ajax'] ?? '') === '1') {
            header('X-IMS-Ajax: 1');
            require IMS_ROOT . '/views/public_course_partial.php';
            exit;
        }

        require IMS_ROOT . '/views/public_courses.view.php';
    }
}
