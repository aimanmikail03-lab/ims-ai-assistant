<?php
// ============================================================
// Admin Courses Controller
// ============================================================

class AdminCoursesController {
    public function index() {
        $db = getDB();

        // ── Handle POST actions ──────────────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrfValidate();
            $action = $_POST['action'] ?? '';

            if ($action === 'add' || $action === 'edit') {
                $data = [
                    ':code'      => strtoupper(trim($_POST['code'])),
                    ':title'     => trim($_POST['title']),
                    ':category'  => validateEnum($_POST['category'] ?? '', ['ADGEA','ICT','Digital','Data','Dev','AI'], 'ADGEA'),
                    ':duration'  => max(1, (int)$_POST['duration']),
                    ':dunit'     => validateEnum($_POST['duration_unit'] ?? '', ['days','hours','weeks'], 'days'),
                    ':capacity'  => max(1, (int)$_POST['capacity']),
                    ':fee'       => max(0, (float)$_POST['fee']),
                    ':venue'     => trim($_POST['venue'] ?? ''),
                    ':academy'   => trim($_POST['academy'] ?? 'ADGEA'),
                    ':month_year'=> trim($_POST['month_year'] ?? ''),
                    ':dates'     => trim($_POST['dates'] ?? ''),
                    ':year'      => (int)($_POST['year'] ?? 0),
                    ':total'     => max(0, (float)($_POST['total'] ?? 0)),
                    ':status'    => validateEnum($_POST['status'] ?? '', ['Active','Inactive'], 'Active'),
                    ':etype'     => validateEnum($_POST['evaluation_type'] ?? '', ['Competency','Industry'], 'Competency'),
                    ':desc'      => '',
                ];
                if ($action === 'add') {
                    $db->prepare("INSERT INTO courses (code,title,category,duration,duration_unit,capacity,fee,venue,academy,month_year,dates,year,total,status,evaluation_type,description) VALUES (:code,:title,:category,:duration,:dunit,:capacity,:fee,:venue,:academy,:month_year,:dates,:year,:total,:status,:etype,:desc)")->execute($data);
                    $_SESSION['flash'] = ['type'=>'success','msg'=>'Course added successfully.'];
                    logActivity('ADD_COURSE', 'courses', $db->lastInsertId(), $data[':title']);
                } else {
                    $data[':id'] = (int)$_POST['id'];
                    $db->prepare("UPDATE courses SET code=:code,title=:title,category=:category,duration=:duration,duration_unit=:dunit,capacity=:capacity,fee=:fee,venue=:venue,academy=:academy,month_year=:month_year,dates=:dates,year=:year,total=:total,status=:status,evaluation_type=:etype,description=:desc WHERE id=:id")->execute($data);
                    $_SESSION['flash'] = ['type'=>'success','msg'=>'Course updated.'];
                    logActivity('EDIT_COURSE', 'courses', $data[':id'], $data[':title']);
                }
            } elseif ($action === 'delete') {
                $id = (int)$_POST['id'];
                $name = $db->prepare("SELECT title FROM courses WHERE id=?")->execute([$id]);
                $db->prepare("DELETE FROM courses WHERE id=?")->execute([$id]);
                $_SESSION['flash'] = ['type'=>'success','msg'=>'Course deleted.'];
                logActivity('DELETE_COURSE', 'courses', $id);
            }
            header('Location: /ims/pages/courses.php'); 
            exit;
        }

        // ── Filters ──────────────────────────────────────────────────
        $search   = trim($_GET['q'] ?? '');
        $catFilter= $_GET['cat'] ?? '';
        $statFilter=$_GET['status'] ?? '';
        $venueFilter=$_GET['venue'] ?? '';
        $where = ['1=1']; 
        $params = [];
        if ($search) { $where[] = "(code LIKE ? OR title LIKE ? OR venue LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
        if ($catFilter) { $where[] = "category=?"; $params[] = $catFilter; }
        if ($statFilter){ $where[] = "status=?"; $params[] = $statFilter; }
        if ($venueFilter){ $where[] = "venue=?"; $params[] = $venueFilter; }
        $whereStr = implode(' AND ', $where);

        $perPage = 10;
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $offset  = ($page - 1) * $perPage;
        $total   = $db->prepare("SELECT COUNT(*) FROM courses WHERE $whereStr");
        $total->execute($params);
        $total = $total->fetchColumn();
        $pages = ceil($total / $perPage);

        $stmt = $db->prepare("SELECT * FROM courses WHERE $whereStr ORDER BY code LIMIT $perPage OFFSET $offset");
        $stmt->execute($params);
        $courses = $stmt->fetchAll();

        $venues = $db->query("SELECT DISTINCT venue FROM courses WHERE venue!='' ORDER BY venue")->fetchAll(PDO::FETCH_COLUMN);
        $grandTotal = $db->query("SELECT COALESCE(SUM(total),0) FROM courses")->fetchColumn();

        // Edit target
        $editId   = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
        $editRow  = null;
        if ($editId) { 
            $s = $db->prepare("SELECT * FROM courses WHERE id=?"); 
            $s->execute([$editId]); 
            $editRow = $s->fetch(); 
        }

        $pageTitle = 'Courses';
        require IMS_ROOT . '/views/admin_courses.view.php';
    }
}
