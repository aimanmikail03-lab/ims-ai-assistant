<?php
// ============================================================
// IMS — Registrations Page
// Place: C:/xampp/htdocs/ims/pages/registrations.php
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'Registrations';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';
require_once IMS_ROOT . '/includes/pagination.php';
require_once IMS_ROOT . '/includes/registration_helper.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfValidate();
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $payload = [
            'participant_id' => $_POST['participant_id'] ?? 0,
            'course_id'      => $_POST['course_id'] ?? 0,
            'intake_date'    => $_POST['intake_date'] ?? '',
            'status'         => $_POST['status'] ?? '',
            'payment_status' => $_POST['payment_status'] ?? '',
            'amount_paid'    => $_POST['amount_paid'] ?? 0,
            'notes'          => $_POST['notes'] ?? '',
        ];
        if ($action === 'add') {
            $res = createRegistration($db, $payload);
            if ($res['ok']) {
                $_SESSION['flash'] = ['type'=>'success','msg'=>"Registration {$res['reg_no']} created."];
                logActivity('ADD_REG','registrations',$res['id'],$res['reg_no']);
            } else {
                $_SESSION['flash'] = ['type'=>'error','msg'=>$res['error']];
            }
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $res = updateRegistration($db, $id, $payload);
            if ($res['ok']) {
                $_SESSION['flash'] = ['type'=>'success','msg'=>'Registration updated.'];
                logActivity('EDIT_REG','registrations',$id);
            } else {
                $_SESSION['flash'] = ['type'=>'error','msg'=>$res['error']];
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM registrations WHERE id=?")->execute([$id]);
        $_SESSION['flash'] = ['type'=>'success','msg'=>'Registration deleted.'];
        logActivity('DELETE_REG','registrations',$id);
    }
    header('Location: registrations.php'); exit;
}

// Filters
$search     = trim($_GET['q'] ?? '');
$statFilter = $_GET['status'] ?? '';
$payFilter  = $_GET['pay'] ?? '';
$courseF    = $_GET['course_id'] ?? '';

$where = ['1=1']; $params = [];
if ($search)    { $where[] = "(r.reg_no LIKE ? OR p.full_name LIKE ? OR c.title LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($statFilter){ $where[] = "r.status=?"; $params[] = $statFilter; }
if ($payFilter) { $where[] = "r.payment_status=?"; $params[] = $payFilter; }
if ($courseF)   { $where[] = "r.course_id=?"; $params[] = $courseF; }
$whereStr = implode(' AND ', $where);

$perPage = 12; $page = max(1,(int)($_GET['p']??1)); $offset = ($page-1)*$perPage;
$total = $db->prepare("SELECT COUNT(*) FROM registrations r JOIN participants p ON p.id=r.participant_id JOIN courses c ON c.id=r.course_id WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();
$pages = ceil($total/$perPage);

$stmt = $db->prepare("
    SELECT r.*, p.full_name, p.organization, c.title AS course_title, c.code AS course_code
    FROM registrations r
    JOIN participants p ON p.id = r.participant_id
    JOIN courses c ON c.id = r.course_id
    WHERE $whereStr
    ORDER BY r.registered_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$regs = $stmt->fetchAll();

$allCourses      = $db->query("SELECT id,code,title,fee FROM courses WHERE status='Active' ORDER BY code")->fetchAll();
$allParticipants = $db->query("SELECT id,full_name,ic_no,organization FROM participants ORDER BY full_name")->fetchAll();

require_once IMS_ROOT . '/includes/header.php';
?>

<div class="admin-section-shell"><div class="admin-section-panel">

<style>
html { overflow-x:hidden; }
.table-responsive { overflow-x:hidden !important; }
.data-table { width:100%; table-layout:fixed; }
.data-table th, .data-table td { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

@media (max-width:1200px) { .data-table .col-optional { display:none; } }
@media (max-width:768px) {
  .filter-bar .form-control[style*="width"] { width:100% !important; }
  .data-table { font-size:11px; }
  .data-table th, .data-table td { padding:4px; }
}
</style>

<div class="breadcrumb reveal-y"><a href="/ims/index.php">Dashboard</a> <span class="sep">›</span> Registrations</div>
<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>Registrations</h1>
        <p><?= $total ?> record<?= $total!=1?'s':'' ?></p>
    </div>
    <button class="btn btn-primary" data-modal-open="modalAdd"><i class="fa fa-plus"></i> New Registration</button>
</div>

<div class="filter-bar reveal-y delay-2">
    <form method="GET" class="d-flex gap-8" style="flex:1;flex-wrap:wrap;align-items:center">
        <div class="search-wrap">
            <i class="fa fa-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Reg No., participant, course…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="status" class="form-control" style="width:140px">
            <option value="">All Status</option>
            <option value="Registered" <?= $statFilter==='Registered'?'selected':'' ?>>Registered</option>
            <option value="Confirmed"  <?= $statFilter==='Confirmed'?'selected':'' ?>>Confirmed</option>
            <option value="Cancelled"  <?= $statFilter==='Cancelled'?'selected':'' ?>>Cancelled</option>
        </select>
        <select name="pay" class="form-control" style="width:130px">
            <option value="">All Payments</option>
            <option value="Pending" <?= $payFilter==='Pending'?'selected':'' ?>>Pending</option>
            <option value="Paid"    <?= $payFilter==='Paid'?'selected':'' ?>>Paid</option>
            <option value="Waived"  <?= $payFilter==='Waived'?'selected':'' ?>>Waived</option>
        </select>
        <select name="course_id" class="form-control" style="width:180px">
            <option value="">All Courses</option>
            <?php foreach ($allCourses as $co): ?>
            <option value="<?= $co['id'] ?>" <?= $courseF==$co['id']?'selected':'' ?>><?= htmlspecialchars($co['code']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary"><i class="fa fa-filter"></i> Filter</button>
        <?php if ($search||$statFilter||$payFilter||$courseF): ?>
        <a href="registrations.php" class="btn btn-secondary"><i class="fa fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="card reveal-y delay-3">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-num">#</th>
                    <th>Reg No.</th>
                    <th>Participant</th>
                    <th>Course</th>
                    <th class="col-optional">Intake Date</th>
                    <th>Status</th>
                    <th class="col-optional">Payment</th>
                    <th class="col-optional">Amt (RM)</th>
                    <th style="width:90px;text-align:center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($regs)): ?>
            <tr><td colspan="9"><div class="empty-state"><i class="fa fa-file-signature"></i><h3>No registrations found</h3></div></td></tr>
            <?php else: ?>
            <?php foreach ($regs as $i => $r): ?>
            <tr>
                <td class="col-num"><?= $offset+$i+1 ?></td>
                <td><span class="fw-600 text-orange"><?= htmlspecialchars($r['reg_no']) ?></span></td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($r['full_name']) ?></div>
                    <div class="fs-12 text-muted"><?= htmlspecialchars($r['organization'] ?? '') ?></div>
                </td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($r['course_code']) ?></div>
                    <div class="fs-12 text-muted truncate" style="max-width:160px"><?= htmlspecialchars($r['course_title']) ?></div>
                </td>
                <td class="col-optional"><?= date('d M Y', strtotime($r['intake_date'])) ?></td>
                <td>
                    <?php $sc = ['Confirmed'=>'badge-green','Registered'=>'badge-yellow','Cancelled'=>'badge-red']; ?>
                    <span class="badge <?= $sc[$r['status']] ?? 'badge-gray' ?>"><?= $r['status'] ?></span>
                </td>
                <td class="col-optional">
                    <span class="badge <?= $r['payment_status']==='Paid'?'badge-green':($r['payment_status']==='Waived'?'badge-blue':'badge-orange') ?>">
                        <?= $r['payment_status'] ?>
                    </span>
                </td>
                <td class="col-optional"><?= $r['amount_paid'] > 0 ? number_format($r['amount_paid'],2) : '—' ?></td>
                <td style="text-align:center">
                    <div class="d-flex gap-8" style="justify-content:center">
                        <button class="btn btn-icon btn-secondary" title="Edit" onclick="openEdit(<?= htmlspecialchars(json_encode($r)) ?>)"><i class="fa fa-pen"></i></button>
                        <form method="POST" onsubmit="return confirm('Delete this registration?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button type="submit" class="btn btn-icon btn-danger" title="Delete"><i class="fa fa-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages>1): ?>
    <div class="card-body" style="padding-top:0">
        <?php renderPager($pages, $page, ['q'=>$search,'status'=>$statFilter,'pay'=>$payFilter]); ?>
    </div>
    <?php endif; ?>
</div>

<!-- ADD MODAL -->
<div class="modal-backdrop" id="modalAdd">
    <div class="modal" style="max-width:640px">
        <div class="modal-header">
            <div class="modal-title"><i class="fa fa-file-signature" style="color:var(--orange);margin-right:8px"></i>New Registration</div>
            <button class="modal-close"><i class="fa fa-xmark"></i></button>
        </div>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <?php include IMS_ROOT.'/includes/registration_form.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Register</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-backdrop" id="modalEdit">
    <div class="modal" style="max-width:640px">
        <div class="modal-header">
            <div class="modal-title"><i class="fa fa-pen" style="color:var(--orange);margin-right:8px"></i>Edit Registration</div>
            <button class="modal-close"><i class="fa fa-xmark"></i></button>
        </div>
        <form method="POST" id="editForm">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="modal-body"><?php include IMS_ROOT.'/includes/registration_form.php'; ?></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(d) {
    document.getElementById('editId').value = d.id;
    const f = document.getElementById('editForm');
    ['participant_id','course_id','intake_date','status','payment_status','amount_paid','notes'].forEach(k => {
        const el = f.querySelector(`[name="${k}"]`);
        if (el) el.value = d[k] ?? '';
    });
    document.getElementById('modalEdit').classList.add('open');
}

// Auto-fill fee when course selected
document.querySelectorAll('[name="course_id"]').forEach(sel => {
    const fees = {<?php foreach ($allCourses as $co): echo $co['id'].':'.$co['fee'].','; endforeach; ?>};
    sel.addEventListener('change', function() {
        const f = fees[this.value] || 0;
        const form = this.closest('form');
        const amtEl = form.querySelector('[name="amount_paid"]');
        if (amtEl && f > 0) amtEl.value = f;
    });
});
</script>
</div></div>
<?php require_once IMS_ROOT.'/includes/footer.php'; ?>
