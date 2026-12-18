<?php
// ============================================================
// IMS v2 — Participant Course Registration  |  portal/register_course.php
// ============================================================
session_start();
define('IMS_ROOT', dirname(__DIR__));
$pageTitle = 'Register for Course';
require_once IMS_ROOT . '/includes/security.php';
require_once IMS_ROOT . '/includes/db.php';
require_once IMS_ROOT . '/includes/auth.php';
require_once IMS_ROOT . '/includes/mailer.php';

$pid = currentParticipantId();
$db  = getDB();

$profile = $db->prepare("SELECT * FROM participants WHERE id=?");
$profile->execute([$pid]); $profile = $profile->fetch();

$courses = $db->query("SELECT * FROM courses WHERE status='Active' ORDER BY category, code")->fetchAll();

// Pre-selected course from URL
$preSelected = (int)($_GET['course_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfValidate();
    $courseId   = (int)$_POST['course_id'];
    $intakeDate = $_POST['intake_date'];

    // Check not already registered
    $dup = $db->prepare("SELECT COUNT(*) FROM registrations WHERE participant_id=? AND course_id=? AND status != 'Cancelled'");
    $dup->execute([$pid, $courseId]); $dup = $dup->fetchColumn();

    if ($dup) {
        setFlash('error', 'You are already registered for this course.');
    } elseif (!$intakeDate || strtotime($intakeDate) < strtotime('today')) {
        setFlash('error', 'Please select a valid future intake date.');
    } else {
        // Auto-generate reg no
        $year = date('Y');
        $last = $db->query("SELECT reg_no FROM registrations WHERE reg_no LIKE 'REG-$year-%' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $seq  = $last ? (int)substr($last, -3) + 1 : 1;
        $regNo = "REG-$year-" . str_pad($seq, 3, '0', STR_PAD_LEFT);

        $db->prepare("INSERT INTO registrations (reg_no,participant_id,course_id,intake_date,status,payment_status,notes) VALUES (?,?,?,?,'Registered','Pending',?)")
           ->execute([$regNo, $pid, $courseId, $intakeDate, $_POST['notes'] ?? '']);

        // Send email
        $course = $db->prepare("SELECT * FROM courses WHERE id=?");
        $course->execute([$courseId]); $course = $course->fetch();
        mailRegistrationConfirmed($profile, $course, ['reg_no'=>$regNo,'intake_date'=>$intakeDate]);

        logActivity('PARTICIPANT_REGISTER', 'registrations', $db->lastInsertId(), "Course $courseId", currentUserId());
        setFlash('success', "Registration $regNo submitted! Pending confirmation from CENTEXS.");
        header('Location: /ims/portal/my_courses.php'); exit;
    }
}

require_once IMS_ROOT . '/includes/portal_header.php';
?>

<div class="portal-section-shell">
<div class="portal-section-panel">

<div class="breadcrumb reveal-y"><a href="/ims/portal/dashboard.php">Dashboard</a> <span class="sep">›</span> Register for Course</div>
<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>Register for a Course</h1>
        <p>Select an ITOP course and preferred intake date</p>
    </div>
    <a href="/ims/public/courses.php" class="btn btn-secondary"><i class="fa fa-list"></i> Browse Courses</a>
</div>

<div class="grid-2 reveal-y delay-2" style="align-items:flex-start">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fa fa-file-signature"></i> Registration Form</div></div>
        <div class="card-body">
            <form method="POST" id="regForm">
                <?= csrfField() ?>

                <!-- Participant info (read-only) -->
                <div style="background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:14px;margin-bottom:20px">
                    <div class="fs-12 fw-600 text-orange" style="margin-bottom:6px;text-transform:uppercase;letter-spacing:.06em">Registering As</div>
                    <div class="fw-600"><?= htmlspecialchars($profile['full_name']) ?></div>
                    <div class="fs-12 text-muted"><?= htmlspecialchars($profile['ic_no']) ?> &nbsp;·&nbsp; <?= htmlspecialchars($profile['organization'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label>Select Course <span class="req">*</span></label>
                    <select name="course_id" id="courseSelect" class="form-control" required onchange="updateCourseInfo()">
                        <option value="">— Choose a course —</option>
                        <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['id'] ?>"
                            data-fee="<?= $c['fee'] ?>"
                            data-dur="<?= $c['duration'] ?> <?= $c['duration_unit'] ?>"
                            data-cap="<?= $c['capacity'] ?>"
                            data-desc="<?= htmlspecialchars($c['description'] ?? '') ?>"
                            <?= $preSelected==$c['id']?'selected':'' ?>>
                            [<?= htmlspecialchars($c['code']) ?>] <?= htmlspecialchars($c['title']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Course detail preview -->
                <div id="coursePreview" style="display:none;background:var(--orange-dim);border:1px solid rgba(232,93,4,.2);border-radius:10px;padding:14px;margin-bottom:16px">
                    <div class="d-flex align-center gap-8 mb-16" style="margin-bottom:10px">
                        <i class="fa fa-book-open" style="color:var(--orange)"></i>
                        <span class="fw-600" id="pv-title"></span>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;font-size:12px">
                        <div><span class="text-muted">Duration:</span> <span class="fw-600" id="pv-dur"></span></div>
                        <div><span class="text-muted">Fee:</span> <span class="fw-600" id="pv-fee"></span></div>
                        <div><span class="text-muted">Capacity:</span> <span class="fw-600" id="pv-cap"></span></div>
                    </div>
                    <div id="pv-desc" class="fs-12 text-muted mt-16" style="margin-top:8px"></div>
                </div>

                <div class="form-group">
                    <label>Preferred Intake Date <span class="req">*</span></label>
                    <input type="date" name="intake_date" class="form-control" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                    <span class="form-hint">Select your preferred start date. Subject to CENTEXS confirmation.</span>
                </div>

                <div class="form-group">
                    <label>Additional Notes / Special Needs</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Any dietary requirements, accessibility needs, or questions…" maxlength="300"></textarea>
                </div>

                <div style="background:var(--blue-dim);border:1px solid rgba(59,130,246,.2);border-radius:10px;padding:12px;font-size:12px;color:#1E40AF;margin-bottom:16px">
                    <i class="fa fa-info-circle" style="margin-right:6px"></i>
                    Your registration will be reviewed and confirmed by CENTEXS staff. You will receive an email notification once confirmed.
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
                    <i class="fa fa-paper-plane"></i> Submit Registration
                </button>
            </form>
        </div>
    </div>

    <!-- Side panel -->
    <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fa fa-circle-info"></i> How It Works</div></div>
            <div class="card-body" style="padding:14px 16px">
                <?php $steps = [['fa-file-signature','Submit Registration','Fill in the form and submit your preferred course and date.'],['fa-envelope','Email Confirmation','CENTEXS will review and send a confirmation email.'],['fa-graduation-cap','Attend Training','Join the training on the confirmed date.'],['fa-certificate','Get Certified','Pass the assessment to receive your certificate.']]; ?>
                <?php foreach ($steps as $i => $s): ?>
                <div style="display:flex;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)">
                    <div style="width:32px;height:32px;background:var(--orange-dim);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i class="fa <?= $s[0] ?>" style="color:var(--orange);font-size:13px"></i>
                    </div>
                    <div>
                        <div class="fw-600 fs-13"><?= $s[1] ?></div>
                        <div class="fs-12 text-muted"><?= $s[2] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fa fa-graduation-cap"></i> My Registrations</div></div>
            <?php
            $myRegs = $db->prepare("SELECT r.reg_no, c.code, r.status, r.intake_date FROM registrations r JOIN courses c ON c.id=r.course_id WHERE r.participant_id=? ORDER BY r.registered_at DESC LIMIT 4");
            $myRegs->execute([$pid]); $myRegs = $myRegs->fetchAll();
            ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Reg No.</th><th>Course</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($myRegs)): ?>
                    <tr><td colspan="3" style="text-align:center;padding:20px;color:var(--text-muted);font-size:13px">No registrations yet</td></tr>
                    <?php else: ?>
                    <?php foreach ($myRegs as $mr): ?>
                    <tr>
                        <td class="fw-600 text-orange fs-12"><?= htmlspecialchars($mr['reg_no']) ?></td>
                        <td class="fw-600 fs-12"><?= htmlspecialchars($mr['code']) ?></td>
                        <td><span class="badge <?= $mr['status']==='Confirmed'?'badge-green':'badge-yellow' ?>"><?= $mr['status'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function updateCourseInfo() {
    const sel = document.getElementById('courseSelect');
    const opt = sel.options[sel.selectedIndex];
    const pv  = document.getElementById('coursePreview');
    if (!sel.value) { pv.style.display='none'; return; }
    pv.style.display='block';
    document.getElementById('pv-title').textContent = opt.text.replace(/^\[.*?\]\s*/,'');
    document.getElementById('pv-dur').textContent   = opt.dataset.dur;
    document.getElementById('pv-fee').textContent   = parseFloat(opt.dataset.fee) > 0 ? 'RM ' + parseFloat(opt.dataset.fee).toFixed(2) : 'FREE';
    document.getElementById('pv-cap').textContent   = opt.dataset.cap + ' pax max';
    document.getElementById('pv-desc').textContent  = opt.dataset.desc;
}
document.addEventListener('DOMContentLoaded', updateCourseInfo);
</script>

</div><!-- .portal-section-panel -->
</div><!-- .portal-section-shell -->

<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
