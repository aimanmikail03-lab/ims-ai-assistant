<?php
// ============================================================
// IMS v2 — My Courses  |  portal/my_courses.php
// ============================================================
session_start();
define('IMS_ROOT', dirname(__DIR__));
$pageTitle = 'My Courses';
require_once IMS_ROOT . '/includes/portal_header.php';

$pid = currentParticipantId();
$db  = getDB();

$tab = $_GET['tab'] ?? 'all';

// Use parameterized queries instead of interpolating $pid
$baseWhere = "r.participant_id=?";
$baseParams = [$pid];
$whereTab = '';
if ($tab === 'upcoming')   $whereTab = " AND r.intake_date >= date('now') AND r.status='Confirmed'";
if ($tab === 'completed')  $whereTab = " AND e.result IS NOT NULL AND e.result != 'Pending'";
if ($tab === 'pending')    $whereTab = " AND r.status='Registered'";

$stmt = $db->prepare("SELECT r.*, c.title AS course_title, c.code AS course_code, c.duration, c.duration_unit, c.fee, e.result, e.cert_issued, e.cert_no, e.attendance_pct, e.score, e.license_no, e.competency_level, e.license_expiry FROM registrations r JOIN courses c ON c.id=r.course_id LEFT JOIN enrolments e ON e.registration_id=r.id WHERE $baseWhere $whereTab ORDER BY r.intake_date DESC");
$stmt->execute($baseParams);
$rows = $stmt->fetchAll();

$countStmt = $db->prepare("SELECT COUNT(*) FROM registrations r JOIN courses c ON c.id=r.course_id LEFT JOIN enrolments e ON e.registration_id=r.id WHERE $baseWhere");
$countStmt->execute($baseParams); $countAll = $countStmt->fetchColumn();
$countStmt = $db->prepare("SELECT COUNT(*) FROM registrations r JOIN courses c ON c.id=r.course_id LEFT JOIN enrolments e ON e.registration_id=r.id WHERE $baseWhere AND r.intake_date >= date('now') AND r.status='Confirmed'");
$countStmt->execute($baseParams); $countUpcoming = $countStmt->fetchColumn();
$countStmt = $db->prepare("SELECT COUNT(*) FROM registrations r JOIN courses c ON c.id=r.course_id LEFT JOIN enrolments e ON e.registration_id=r.id WHERE $baseWhere AND e.result IS NOT NULL AND e.result != 'Pending'");
$countStmt->execute($baseParams); $countCompleted = $countStmt->fetchColumn();
$countStmt = $db->prepare("SELECT COUNT(*) FROM registrations r JOIN courses c ON c.id=r.course_id LEFT JOIN enrolments e ON e.registration_id=r.id WHERE $baseWhere AND r.status='Registered'");
$countStmt->execute($baseParams); $countPending = $countStmt->fetchColumn();

$counts = [
    'all'       => $countAll,
    'upcoming'  => $countUpcoming,
    'completed' => $countCompleted,
    'pending'   => $countPending,
];
?>

<div class="portal-section-shell">
<div class="portal-section-panel">

<div class="breadcrumb reveal-y"><a href="/ims/portal/dashboard.php">Dashboard</a> <span class="sep">›</span> My Courses</div>
<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>My Courses</h1>
        <p>All your training registrations and history</p>
    </div>
    <a href="/ims/portal/register_course.php" class="btn btn-primary"><i class="fa fa-plus"></i> Register New</a>
</div>

<!-- TABS -->
<div class="reveal-y delay-2" style="display:flex;gap:6px;margin-bottom:18px;border-bottom:2px solid var(--border);padding-bottom:0">
    <?php foreach (['all'=>'All','upcoming'=>'Upcoming','completed'=>'Completed','pending'=>'Pending Confirmation'] as $k => $label): ?>
    <a href="?tab=<?= $k ?>" style="padding:9px 16px;font-size:13px;font-weight:600;color:<?= $tab===$k?'var(--orange)':'var(--text-muted)' ?>;border-bottom:2px solid <?= $tab===$k?'var(--orange)':'transparent' ?>;margin-bottom:-2px;transition:.15s">
        <?= $label ?>
        <span style="margin-left:6px;background:<?= $tab===$k?'var(--orange)':'var(--border)' ?>;color:<?= $tab===$k?'#fff':'var(--text-muted)' ?>;padding:1px 8px;border-radius:20px;font-size:11px"><?= $counts[$k] ?></span>
    </a>
    <?php endforeach; ?>
</div>

<?php if (empty($rows)): ?>
<div class="card reveal-y delay-3"><div class="empty-state"><i class="fa fa-graduation-cap"></i><h3>No courses found</h3><p><a href="/ims/portal/register_course.php" style="color:var(--orange)">Register for a course</a> to get started.</p></div></div>
<?php else: ?>

<div class="reveal-y delay-3" style="display:flex;flex-direction:column;gap:14px">
<?php foreach ($rows as $r): ?>
<div class="card" style="border-left:3px solid <?= $r['status']==='Confirmed'?'var(--green)':($r['status']==='Registered'?'var(--yellow)':'var(--border)') ?>">
    <div style="padding:18px 20px;display:flex;gap:16px;align-items:flex-start">
        <!-- Date badge -->
        <div style="width:52px;height:52px;background:var(--surface2);border:1px solid var(--border);border-radius:11px;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0">
            <span style="font-size:18px;font-weight:700;color:var(--navy);line-height:1"><?= date('d', strtotime($r['intake_date'])) ?></span>
            <span style="font-size:10px;text-transform:uppercase;color:var(--text-muted);font-weight:600"><?= date('M Y', strtotime($r['intake_date'])) ?></span>
        </div>

        <!-- Details -->
        <div style="flex:1;min-width:0">
            <div style="display:flex;align-items:flex-start;gap:10px;flex-wrap:wrap">
                <div style="flex:1;min-width:0">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
                        <span class="fw-600 text-orange fs-12"><?= htmlspecialchars($r['course_code']) ?></span>
                        <span class="badge <?= $r['status']==='Confirmed'?'badge-green':'badge-yellow' ?>"><?= $r['status'] ?></span>
                        <?php if ($r['payment_status']): ?>
                        <span class="badge <?= $r['payment_status']==='Paid'?'badge-green':'badge-orange' ?>"><?= $r['payment_status'] ?></span>
                        <?php endif; ?>
                        <?php if ($r['result']): ?>
                        <span class="badge <?= $r['result']==='Pass'?'badge-green':'badge-red' ?>"><?= $r['result'] ?></span>
                        <?php endif; ?>
                        <?php if ($r['cert_issued']): ?>
                        <span class="badge badge-blue"><i class="fa fa-certificate"></i> <?= htmlspecialchars($r['cert_no']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="fw-600" style="font-size:15px;color:var(--navy)"><?= htmlspecialchars($r['course_title']) ?></div>
                    <div style="display:flex;gap:14px;margin-top:6px;flex-wrap:wrap">
                        <span class="fs-12 text-muted"><i class="fa fa-clock" style="margin-right:4px;color:var(--orange)"></i><?= $r['duration'] ?> <?= $r['duration_unit'] ?></span>
                        <span class="fs-12 text-muted"><i class="fa fa-hashtag" style="margin-right:4px;color:var(--orange)"></i><?= htmlspecialchars($r['reg_no']) ?></span>
                        <?php if ($r['fee'] > 0): ?>
                        <span class="fs-12 text-muted"><i class="fa fa-money-bill" style="margin-right:4px;color:var(--orange)"></i>RM <?= number_format($r['fee'],2) ?></span>
                        <?php else: ?>
                        <span class="fs-12" style="color:var(--green)"><i class="fa fa-tag" style="margin-right:4px"></i>FREE</span>
                        <?php endif; ?>
                    </div>

                    <!-- Attendance + score bar if enrolled -->
                    <?php if ($r['attendance_pct'] > 0 || $r['score'] > 0): ?>
                    <div style="display:flex;gap:20px;margin-top:10px;flex-wrap:wrap">
                        <div style="flex:1;min-width:120px">
                            <div class="fs-12 text-muted" style="margin-bottom:3px">Attendance: <?= $r['attendance_pct'] ?>%</div>
                            <div style="height:5px;background:var(--border);border-radius:3px"><div style="height:100%;width:<?= min(100,$r['attendance_pct']) ?>%;background:<?= $r['attendance_pct']>=80?'var(--green)':'var(--red)' ?>;border-radius:3px"></div></div>
                        </div>
                        <div style="flex:1;min-width:120px">
                            <div class="fs-12 text-muted" style="margin-bottom:3px">Score: <?= $r['score'] ?>/100</div>
                            <div style="height:5px;background:var(--border);border-radius:3px"><div style="height:100%;width:<?= min(100,$r['score']) ?>%;background:<?= $r['score']>=50?'var(--blue)':'var(--red)' ?>;border-radius:3px"></div></div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($r['license_no'])): ?>
                    <div class="fs-12 text-muted" style="margin-top:10px;padding-top:8px;border-top:1px solid var(--border)">
                        <i class="fa fa-id-card" style="color:var(--orange);margin-right:4px"></i>
                        Chargeman/Competency License
                        <span class="fw-600" style="color:var(--navy)"><?= htmlspecialchars($r['license_no']) ?></span>
                        <?php if (!empty($r['competency_level'])): ?>
                        <span class="badge badge-orange" style="margin-left:6px"><?= htmlspecialchars($r['competency_level']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($r['license_expiry'])): ?>
                        · expires <?= date('d M Y', strtotime($r['license_expiry'])) ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Actions -->
                <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end">
                    <?php if ($r['cert_issued']): ?>
                    <a href="/ims/portal/certificate.php?reg_id=<?= $r['id'] ?>" class="btn btn-success btn-sm"><i class="fa fa-print"></i> Print Cert</a>
                    <?php endif; ?>
                    <?php
                    // Check if eval already submitted
                    $evalDone = false;
                    if ($r['result'] === 'Pass') {
                        $e2 = $db->prepare("SELECT COUNT(*) FROM evaluations WHERE registration_id=?");
                        $e2->execute([$r['id']]); $evalDone = $e2->fetchColumn() > 0;
                    }
                    ?>
                    <?php if ($r['result'] === 'Pass' && !$evalDone): ?>
                    <a href="/ims/portal/evaluation.php?reg_id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm"><i class="fa fa-star"></i> Evaluate</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

</div><!-- .portal-section-panel -->
</div><!-- .portal-section-shell -->

<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
