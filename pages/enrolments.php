<?php
// ============================================================
// IMS — Enrolments Page
// Place: C:/xampp/htdocs/ims/pages/enrolments.php
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'Enrolments';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';
require_once IMS_ROOT . '/includes/pagination.php';

$db = getDB();

function generateCertNo(PDO $db): string {
    $year = date('Y');
    $last = $db->query("SELECT cert_no FROM enrolments WHERE cert_no LIKE 'CERT-$year-%' ORDER BY id DESC LIMIT 1")->fetchColumn();
    $seq  = $last ? (int)substr($last, -3) + 1 : 1;
    return "CERT-$year-" . str_pad($seq, 3, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfValidate();
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        $id    = (int)$_POST['id'];
        $att   = max(0, min(100, (float)$_POST['attendance_pct']));

        // FR-05: Industry courses carry attendance only — strip grade data server-side
        $etype = $db->prepare("SELECT c.evaluation_type FROM enrolments e JOIN registrations r ON r.id=e.registration_id JOIN courses c ON c.id=r.course_id WHERE e.id=?");
        $etype->execute([$id]);
        $isIndustry = ($etype->fetchColumn() === 'Industry');

        if ($isIndustry) {
            $score = null; $result = null; $cert = 0; $certNo = null;
            $licNo = ''; $licLvl = ''; $licExp = '';
        } else {
            // AC 2.2: Competency submissions must include an explicit Pass/Fail result
            if (!in_array($_POST['result'] ?? '', ['Pass','Fail'], true)) {
                $_SESSION['flash'] = ['type'=>'warning','msg'=>'Competency Result (Pass/Fail) is required for Competency courses. Please choose a result.'];
                header('Location: enrolments.php'); exit;
            }
            $score = max(0, min(100, (float)$_POST['score']));
            $result= $score >= 50 && $att >= 80 ? 'Pass' : 'Fail';
            $manualResult = validateEnum($_POST['result'] ?? '', ['Pass','Fail','Pending'], '');
            $result= $manualResult ?: $result; // allow manual override
            $cert  = (int)$_POST['cert_issued'];
            $certNo= null;
            if ($cert) {
                $existing = $db->prepare("SELECT cert_no FROM enrolments WHERE id=?");
                $existing->execute([$id]);
                $existing = $existing->fetchColumn();
                $certNo = $existing ?: generateCertNo($db);
            }
            // Chargeman license fields (optional, Competency only)
            $licNo  = trim(substr($_POST['license_no'] ?? '', 0, 60));
            $licLvl = trim(substr($_POST['competency_level'] ?? '', 0, 20));
            $licExp = trim($_POST['license_expiry'] ?? '');
            if ($licExp !== '' && !validateDate($licExp)) $licExp = '';
        }
        $db->prepare("UPDATE enrolments SET attendance_pct=?,score=?,result=?,cert_issued=?,cert_no=?,license_no=?,competency_level=?,license_expiry=? WHERE id=?")
           ->execute([$att, $score, $result, $cert, $certNo, $licNo, $licLvl, $licExp, $id]);
        $_SESSION['flash'] = ['type'=>'success','msg'=>'Enrolment record updated.'];
        logActivity('UPDATE_ENROLMENT','enrolments',$id);
    }
    header('Location: enrolments.php'); exit;
}

// Filters
$search    = trim($_GET['q'] ?? '');
$resFilter = $_GET['result'] ?? '';
$certFilter= $_GET['cert'] ?? '';

$where = ['1=1']; $params = [];
if ($search)    { $where[] = "(r.reg_no LIKE ? OR p.full_name LIKE ? OR c.code LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($resFilter) { $where[] = "e.result=?"; $params[] = $resFilter; }
if ($certFilter !== '') { $where[] = "e.cert_issued=?"; $params[] = $certFilter; }
$whereStr = implode(' AND ', $where);

$perPage = 12; $page = max(1,(int)($_GET['p']??1)); $offset = ($page-1)*$perPage;
$total = $db->prepare("SELECT COUNT(*) FROM enrolments e JOIN registrations r ON r.id=e.registration_id JOIN participants p ON p.id=r.participant_id JOIN courses c ON c.id=r.course_id WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();
$pages = ceil($total/$perPage);

$stmt = $db->prepare("
    SELECT e.*, r.reg_no, r.intake_date, p.full_name, p.organization,
           c.title AS course_title, c.code AS course_code, c.evaluation_type
    FROM enrolments e
    JOIN registrations r ON r.id = e.registration_id
    JOIN participants p ON p.id = r.participant_id
    JOIN courses c ON c.id = r.course_id
    WHERE $whereStr
    ORDER BY e.enrolled_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$enrolments = $stmt->fetchAll();

// Summary stats
$stats = $db->query("SELECT result, COUNT(*) AS cnt FROM enrolments GROUP BY result")->fetchAll();
$statMap = array_column($stats, 'cnt', 'result');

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
  .kpi-grid { grid-template-columns:repeat(2,1fr) !important; }
  .filter-bar .form-control[style*="width"] { width:100% !important; }
}
@media (max-width:480px) {
  .kpi-grid { grid-template-columns:1fr !important; }
  .data-table { font-size:11px; }
}
.seg-toggle{display:flex;border:1.5px solid var(--border);border-radius:10px;overflow:hidden;background:var(--surface)}
.seg-toggle label{flex:1;text-align:center;padding:8px 12px;font-size:13px;font-weight:600;color:var(--text-muted);cursor:pointer;transition:all var(--transition);user-select:none}
.seg-toggle label:hover{color:var(--navy)}
.seg-toggle input{display:none}
.seg-toggle input:checked + span{color:var(--orange);background:var(--orange-dim)}
.seg-toggle.locked{opacity:.5;pointer-events:none;cursor:not-allowed}
.form-control.locked{opacity:.5;cursor:not-allowed;background:var(--bg)}
</style>

<div class="breadcrumb reveal-y"><a href="/ims/index.php">Dashboard</a> <span class="sep">›</span> Enrolments</div>
<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>Enrolments</h1>
        <p><?= $total ?> enrolment<?= $total!=1?'s':'' ?> — update attendance, scores & certificates</p>
    </div>
</div>

<!-- Quick stats -->
<div class="kpi-grid reveal-y delay-2" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px">
    <div class="kpi-card">
        <div class="kpi-icon blue"><i class="fa fa-graduation-cap"></i></div>
        <div class="kpi-body"><div class="kpi-value"><?= $total ?></div><div class="kpi-label">Total Enrolments</div></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fa fa-circle-check"></i></div>
        <div class="kpi-body"><div class="kpi-value"><?= $statMap['Pass'] ?? 0 ?></div><div class="kpi-label">Passed</div></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red"><i class="fa fa-circle-xmark"></i></div>
        <div class="kpi-body"><div class="kpi-value"><?= $statMap['Fail'] ?? 0 ?></div><div class="kpi-label">Failed</div></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon orange"><i class="fa fa-certificate"></i></div>
        <div class="kpi-body">
            <div class="kpi-value"><?= $db->query("SELECT COUNT(*) FROM enrolments WHERE cert_issued=1")->fetchColumn() ?></div>
            <div class="kpi-label">Certs Issued</div>
        </div>
    </div>
</div>

<div class="filter-bar reveal-y delay-3">
    <form method="GET" class="d-flex gap-8" style="flex:1;flex-wrap:wrap;align-items:center">
        <div class="search-wrap">
            <i class="fa fa-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Name, Reg No., course code…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="result" class="form-control" style="width:130px">
            <option value="">All Results</option>
            <option value="Pass"    <?= $resFilter==='Pass'?'selected':'' ?>>Pass</option>
            <option value="Fail"    <?= $resFilter==='Fail'?'selected':'' ?>>Fail</option>
            <option value="Pending" <?= $resFilter==='Pending'?'selected':'' ?>>Pending</option>
        </select>
        <select name="cert" class="form-control" style="width:150px">
            <option value="">All Certificates</option>
            <option value="1" <?= $certFilter==='1'?'selected':'' ?>>Cert Issued</option>
            <option value="0" <?= $certFilter==='0'?'selected':'' ?>>No Cert Yet</option>
        </select>
        <button type="submit" class="btn btn-secondary"><i class="fa fa-filter"></i> Filter</button>
        <?php if ($search||$resFilter||$certFilter!==''): ?>
        <a href="enrolments.php" class="btn btn-secondary"><i class="fa fa-xmark"></i> Clear</a>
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
                    <th class="col-optional">Intake</th>
                    <th>Attendance %</th>
                    <th>Score</th>
                    <th>Result</th>
                    <th class="col-optional">Certificate</th>
                    <th style="width:70px;text-align:center">Edit</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($enrolments)): ?>
            <tr><td colspan="10"><div class="empty-state"><i class="fa fa-graduation-cap"></i><h3>No enrolments yet</h3><p>Confirm a registration to create an enrolment record.</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($enrolments as $i => $e): ?>
            <tr>
                <td class="col-num"><?= $offset+$i+1 ?></td>
                <td><span class="fw-600 text-orange"><?= htmlspecialchars($e['reg_no']) ?></span></td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($e['full_name']) ?></div>
                    <div class="fs-12 text-muted"><?= htmlspecialchars($e['organization'] ?? '') ?></div>
                </td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($e['course_code']) ?></div>
                    <div class="fs-12 text-muted truncate" style="max-width:150px"><?= htmlspecialchars($e['course_title']) ?></div>
                    <span class="badge <?= ($e['evaluation_type'] ?? 'Competency')==='Industry'?'badge-blue':'badge-orange' ?>" style="margin-top:4px"><?= $e['evaluation_type'] ?? 'Competency' ?></span>
                </td>
                <td class="col-optional"><?= date('d M Y', strtotime($e['intake_date'])) ?></td>
                <td>
                    <div class="d-flex align-center gap-8">
                        <div style="flex:1;height:6px;background:var(--border);border-radius:3px;min-width:60px">
                            <div style="height:100%;width:<?= min(100,$e['attendance_pct']) ?>%;background:<?= $e['attendance_pct']>=80?'var(--green)':'var(--red)' ?>;border-radius:3px"></div>
                        </div>
                        <span class="fs-12 fw-600"><?= $e['attendance_pct'] ?>%</span>
                    </div>
                </td>
                <td><span class="fw-600"><?= $e['score'] ?? '—' ?></span></td>
                <td>
                    <?php $rc = ['Pass'=>'badge-green','Fail'=>'badge-red','Pending'=>'badge-yellow']; ?>
                    <span class="badge <?= $rc[$e['result']] ?? 'badge-gray' ?>"><?= $e['result'] ?></span>
                </td>
                <td class="col-optional">
                    <?php if ($e['cert_issued']): ?>
                    <span class="badge badge-green"><i class="fa fa-certificate"></i> <?= htmlspecialchars($e['cert_no']) ?></span>
                    <?php else: ?>
                    <span class="text-muted fs-12">Not issued</span>
                    <?php endif; ?>
                    <?php if (!empty($e['license_no'])): ?>
                    <div class="fs-12 text-muted" style="margin-top:4px;white-space:nowrap">
                        <i class="fa fa-id-card" style="color:var(--orange);margin-right:3px"></i>
                        <?= htmlspecialchars($e['license_no']) ?><?= !empty($e['competency_level']) ? ' · '.htmlspecialchars($e['competency_level']) : '' ?>
                    </div>
                    <?php endif; ?>
                </td>
                <td style="text-align:center">
                    <button class="btn btn-icon btn-secondary" title="Update" onclick="openEdit(<?= htmlspecialchars(json_encode($e)) ?>)"><i class="fa fa-pen"></i></button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages>1): ?>
    <div class="card-body" style="padding-top:0">
        <?php renderPager($pages, $page, ['q'=>$search,'result'=>$resFilter,'cert'=>$certFilter]); ?>
    </div>
    <?php endif; ?>
</div>

<!-- EDIT MODAL -->
<div class="modal-backdrop" id="modalEdit">
    <div class="modal" style="max-width:480px">
        <div class="modal-header">
            <div class="modal-title"><i class="fa fa-pen" style="color:var(--orange);margin-right:8px"></i>Update Enrolment</div>
            <button class="modal-close"><i class="fa fa-xmark"></i></button>
        </div>
        <form method="POST" id="editForm">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editId">
            <div class="modal-body">
                <div id="editInfo" class="alert alert-info mb-16" style="margin-bottom:16px"></div>
                <div id="industryBanner" class="alert alert-info mb-16" style="display:none;margin-bottom:16px">
                    <i class="fa fa-info-circle"></i> This is an Industry course. Only attendance tracking is required. Assessment fields are locked.
                </div>
                <div class="form-grid form-grid-2">
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Attendance</label>
                        <div class="seg-toggle" id="attSeg">
                            <label><input type="radio" name="att_toggle" value="100"><span>Present</span></label>
                            <label><input type="radio" name="att_toggle" value="0"><span>Absent</span></label>
                        </div>
                        <input type="hidden" name="attendance_pct" id="editAtt" value="0">
                        <span class="form-hint">Min 80% to pass.</span>
                    </div>
                    <div class="form-group">
                        <label>Score (out of 100)</label>
                        <input type="number" name="score" id="editScore" class="form-control" min="0" max="100" step="0.1">
                        <span class="form-hint">Min 50 to pass.</span>
                    </div>
                    <div class="form-group">
                        <label>Competency Result</label>
                        <div class="seg-toggle" id="resSeg">
                            <label><input type="radio" name="result_toggle" value="Pass"><span>Pass</span></label>
                            <label><input type="radio" name="result_toggle" value="Fail"><span>Fail</span></label>
                        </div>
                        <input type="hidden" name="result" id="editResult" value="Pending">
                        <span class="form-hint">Required for Competency courses.</span>
                    </div>
                    <div class="form-group">
                        <label>Issue Certificate?</label>
                        <select name="cert_issued" id="editCert" class="form-control">
                            <option value="0">No</option>
                            <option value="1">Yes — Issue Certificate</option>
                        </select>
                    </div>
                    <div class="form-section-title" style="grid-column:1/-1">Chargeman License (optional)</div>
                    <div class="form-group">
                        <label>License / Reg. No.</label>
                        <input type="text" name="license_no" id="editLicNo" class="form-control" maxlength="60" placeholder="e.g. ST/CE/2020/1234">
                        <span class="form-hint">Suruhanjaya Tenaga registration no.</span>
                    </div>
                    <div class="form-group">
                        <label>Competency Level</label>
                        <input type="text" name="competency_level" id="editLicLvl" class="form-control" maxlength="20" placeholder="e.g. A1, B0">
                    </div>
                    <div class="form-group">
                        <label>License Expiry</label>
                        <input type="date" name="license_expiry" id="editLicExp" class="form-control">
                    </div>
                </div>
                <div id="autoHint" class="alert alert-info mt-16" style="margin-top:16px;font-size:12px">
                    <i class="fa fa-info-circle"></i> Result auto-sets based on score ≥50 &amp; attendance ≥80%. You can override manually.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
const editAtt  = () => document.getElementById('editAtt');
const editScore= () => document.getElementById('editScore');
const editRes  = () => document.getElementById('editResult');
const editCert = () => document.getElementById('editCert');
const editLicNo= () => document.getElementById('editLicNo');
const editLicLvl=() => document.getElementById('editLicLvl');
const editLicExp=() => document.getElementById('editLicExp');
const attSeg   = () => document.getElementById('attSeg');
const resSeg   = () => document.getElementById('resSeg');

document.querySelectorAll('input[name="att_toggle"]').forEach(r => r.addEventListener('change', () => {
    if (r.checked) { editAtt().value = r.value; setAutoResult(); }
}));
document.querySelectorAll('input[name="result_toggle"]').forEach(r => r.addEventListener('change', () => {
    if (r.checked) editRes().value = r.value;
}));

function setAutoResult() {
    if (parseFloat(editAtt().value)>=80 && parseFloat(editScore().value)>=50) editRes().value='Pass';
    else if (editScore().value !== '' || editAtt().value !== '0') editRes().value='Fail';
}
editAtt().addEventListener('input', setAutoResult);
editScore().addEventListener('input', setAutoResult);

function openEdit(d) {
    const isIndustry = d.evaluation_type === 'Industry';
    document.getElementById('editId').value = d.id;
    editAtt().value   = parseFloat(d.attendance_pct) || 0;
    editScore().value = (d.score === null || d.score === '' ) ? '' : d.score;
    editRes().value   = d.result || 'Pending';
    editCert().value  = d.cert_issued || 0;
    editLicNo().value = d.license_no || '';
    editLicLvl().value= d.competency_level || '';
    editLicExp().value= d.license_expiry || '';
    document.getElementById('editInfo').innerHTML =
        `<i class="fa fa-info-circle"></i> <strong>${d.full_name}</strong> — ${d.course_code}: ${d.course_title}`;
    document.getElementById('modalEdit').classList.add('open');

    const attVal = parseFloat(d.attendance_pct) || 0;
    document.querySelectorAll('input[name="att_toggle"]').forEach(r => { r.checked = (r.value === (attVal >= 50 ? '100' : '0')); });
    document.querySelectorAll('input[name="result_toggle"]').forEach(r => { r.checked = (r.value === d.result); });

    // FR-02/03/04: Industry courses lock all grading + certificate fields
    document.getElementById('industryBanner').style.display = isIndustry ? 'flex' : 'none';
    document.getElementById('autoHint').style.display       = isIndustry ? 'none' : 'flex';
    resSeg().classList.toggle('locked', isIndustry);
    editScore().classList.toggle('locked', isIndustry);
    editCert().classList.toggle('locked', isIndustry);
    editLicNo().classList.toggle('locked', isIndustry);
    editLicLvl().classList.toggle('locked', isIndustry);
    editLicExp().classList.toggle('locked', isIndustry);
    resSeg().querySelectorAll('input').forEach(i => i.disabled = isIndustry);
    editScore().disabled = isIndustry;
    editCert().disabled  = isIndustry;
    editRes().disabled   = isIndustry;
    editLicNo().disabled = isIndustry;
    editLicLvl().disabled= isIndustry;
    editLicExp().disabled= isIndustry;
}
</script>
</div></div>
<?php require_once IMS_ROOT.'/includes/footer.php'; ?>
