<?php
// ============================================================
// IMS — Participants Page
// Place: C:/xampp/htdocs/ims/pages/participants.php
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'Participants';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfValidate();
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $data = [
            ':ic'    => trim($_POST['ic_no']),
            ':name'  => trim($_POST['full_name']),
            ':email' => trim($_POST['email'] ?? ''),
            ':phone' => trim($_POST['phone'] ?? ''),
            ':org'   => trim($_POST['organization'] ?? ''),
            ':desig' => trim($_POST['designation'] ?? ''),
            ':sector'=> validateEnum($_POST['sector'] ?? '', ['Government','Private','GLC','NGO','Individual'], 'Government'),
            ':dist'  => trim($_POST['district'] ?? ''),
            ':state' => trim($_POST['state'] ?? 'Sarawak'),
        ];
        if ($action === 'add') {
            try {
                $db->prepare("INSERT INTO participants (ic_no,full_name,email,phone,organization,designation,sector,district,state) VALUES (:ic,:name,:email,:phone,:org,:desig,:sector,:dist,:state)")->execute($data);
                $_SESSION['flash'] = ['type'=>'success','msg'=>'Participant added successfully.'];
                logActivity('ADD_PARTICIPANT','participants',$db->lastInsertId(),$data[':name']);
            } catch (Exception $e) {
                $_SESSION['flash'] = ['type'=>'error','msg'=>'IC No. already exists in the system.'];
            }
        } else {
            $data[':id'] = (int)$_POST['id'];
            $db->prepare("UPDATE participants SET ic_no=:ic,full_name=:name,email=:email,phone=:phone,organization=:org,designation=:desig,sector=:sector,district=:dist,state=:state WHERE id=:id")->execute($data);
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Participant updated.'];
            logActivity('EDIT_PARTICIPANT','participants',$data[':id'],$data[':name']);
        }
   } elseif ($action === 'delete') {

        $id = (int)$_POST['id'];

        try {

            $db->beginTransaction();

            // Delete evaluations
            $db->prepare("DELETE FROM evaluations WHERE participant_id=?")
            ->execute([$id]);

            // Delete notifications
            $db->prepare("DELETE FROM notifications WHERE participant_id=?")
            ->execute([$id]);

            // Delete registrations
            $db->prepare("DELETE FROM registrations WHERE participant_id=?")
            ->execute([$id]);

            // Delete user account
            $db->prepare("DELETE FROM users WHERE participant_id=?")
            ->execute([$id]);

            // Finally delete participant
            $db->prepare("DELETE FROM participants WHERE id=?")
            ->execute([$id]);

            $db->commit();

            $_SESSION['flash'] = [
                'type' => 'success',
                'msg'  => 'Participant removed.'
            ];

            logActivity('DELETE_PARTICIPANT','participants',$id);

        } catch (Exception $e) {

            $db->rollBack();

            $_SESSION['flash'] = [
                'type' => 'error',
                'msg'  => $e->getMessage()
            ];

        }
    }
    header('Location: participants.php'); exit;
}

// Filters
$search     = trim($_GET['q'] ?? '');
$secFilter  = $_GET['sector'] ?? '';
$distFilter = $_GET['district'] ?? '';

$where = ['1=1']; $params = [];
if ($search)    { $where[] = "(p.ic_no LIKE ? OR p.full_name LIKE ? OR p.organization LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($secFilter) { $where[] = "p.sector=?"; $params[] = $secFilter; }
if ($distFilter){ $where[] = "p.district=?"; $params[] = $distFilter; }
$whereStr = implode(' AND ', $where);

$perPage = 12; $page = max(1,(int)($_GET['p']??1)); $offset = ($page-1)*$perPage;
$total = $db->prepare("SELECT COUNT(*) FROM participants p WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();
$pages = ceil($total/$perPage);

$stmt = $db->prepare("
    SELECT p.*, 
           COUNT(r.id) AS reg_count
    FROM participants p
    LEFT JOIN registrations r ON r.participant_id = p.id
    WHERE $whereStr
    GROUP BY p.id
    ORDER BY p.full_name
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$participants = $stmt->fetchAll();

$districts = $db->query("SELECT DISTINCT district FROM participants WHERE district!='' ORDER BY district")->fetchAll(PDO::FETCH_COLUMN);

require_once IMS_ROOT . '/includes/header.php';
?>

<div class="breadcrumb"><a href="/ims/index.php">Dashboard</a> <span class="sep">›</span> Participants</div>
<div class="page-header">
    <div class="page-header-left">
        <h1>Participants</h1>
        <p><?= $total ?> participant<?= $total!=1?'s':'' ?> registered</p>
    </div>
    <button class="btn btn-primary" data-modal-open="modalAdd"><i class="fa fa-plus"></i> Add Participant</button>
</div>

<div class="filter-bar">
    <form method="GET" class="d-flex gap-8" style="flex:1;flex-wrap:wrap;align-items:center">
        <div class="search-wrap">
            <i class="fa fa-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Name, IC No., organization…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="sector" class="form-control" style="width:140px">
            <option value="">All Sectors</option>
            <?php foreach (['Government','Private','GLC','NGO','Individual'] as $s): ?>
            <option value="<?= $s ?>" <?= $secFilter===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
        <select name="district" class="form-control" style="width:130px">
            <option value="">All Districts</option>
            <?php foreach ($districts as $d): ?>
            <option value="<?= htmlspecialchars($d) ?>" <?= $distFilter===$d?'selected':'' ?>><?= htmlspecialchars($d) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary"><i class="fa fa-filter"></i> Filter</button>
        <?php if ($search||$secFilter||$distFilter): ?>
        <a href="participants.php" class="btn btn-secondary"><i class="fa fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-num">#</th>
                    <th>IC No.</th>
                    <th>Full Name</th>
                    <th>Organization</th>
                    <th>Sector</th>
                    <th>District</th>
                    <th>Contact</th>
                    <th>Regs</th>
                    <th style="width:90px;text-align:center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($participants)): ?>
            <tr><td colspan="9"><div class="empty-state"><i class="fa fa-users"></i><h3>No participants found</h3><p>Add a participant to get started.</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($participants as $i => $p): ?>
            <tr>
                <td class="col-num"><?= $offset+$i+1 ?></td>
                <td><span class="fw-600 fs-12"><?= htmlspecialchars($p['ic_no']) ?></span></td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($p['full_name']) ?></div>
                    <?php if ($p['designation']): ?><div class="fs-12 text-muted"><?= htmlspecialchars($p['designation']) ?></div><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($p['organization'] ?? '—') ?></td>
                <td><span class="badge <?= $p['sector']==='Government'?'badge-blue':($p['sector']==='Private'?'badge-orange':'badge-gray') ?>"><?= htmlspecialchars($p['sector']) ?></span></td>
                <td><?= htmlspecialchars($p['district'] ?? '—') ?></td>
                <td>
                    <?php if ($p['email']): ?><div class="fs-12"><i class="fa fa-envelope text-muted" style="width:14px"></i> <?= htmlspecialchars($p['email']) ?></div><?php endif; ?>
                    <?php if ($p['phone']): ?><div class="fs-12"><i class="fa fa-phone text-muted" style="width:14px"></i> <?= htmlspecialchars($p['phone']) ?></div><?php endif; ?>
                </td>
                <td><span class="badge badge-blue"><?= $p['reg_count'] ?></span></td>
                <td style="text-align:center">
                    <div class="d-flex gap-8" style="justify-content:center">
                        <button class="btn btn-icon btn-secondary" title="Edit" onclick="openEdit(<?= htmlspecialchars(json_encode($p)) ?>)"><i class="fa fa-pen"></i></button>
                        <form method="POST" onsubmit="return confirm('Remove this participant? This will also delete their registrations.')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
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
        <div class="pagination">
            <?php for($i=1;$i<=$pages;$i++): ?>
            <a href="?p=<?= $i ?>&q=<?= urlencode($search) ?>&sector=<?= urlencode($secFilter) ?>&district=<?= urlencode($distFilter) ?>"
               class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ADD MODAL -->
<div class="modal-backdrop" id="modalAdd">
    <div class="modal" style="max-width:680px">
        <div class="modal-header">
            <div class="modal-title"><i class="fa fa-user-plus" style="color:var(--orange);margin-right:8px"></i>Add Participant</div>
            <button class="modal-close"><i class="fa fa-xmark"></i></button>
        </div>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-body"><?php include IMS_ROOT.'/includes/participant_form.php'; ?></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-backdrop" id="modalEdit">
    <div class="modal" style="max-width:680px">
        <div class="modal-header">
            <div class="modal-title"><i class="fa fa-user-pen" style="color:var(--orange);margin-right:8px"></i>Edit Participant</div>
            <button class="modal-close"><i class="fa fa-xmark"></i></button>
        </div>
        <form method="POST" id="editForm">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="modal-body"><?php include IMS_ROOT.'/includes/participant_form.php'; ?></div>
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
    ['ic_no','full_name','email','phone','organization','designation','sector','district','state'].forEach(k => {
        const el = f.querySelector(`[name="${k}"]`);
        if (el) el.value = d[k] ?? '';
    });
    document.getElementById('modalEdit').classList.add('open');
}
</script>
<?php require_once IMS_ROOT.'/includes/footer.php'; ?>
