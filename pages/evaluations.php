<?php
// ============================================================
// IMS v2 — Evaluations (Admin)  |  pages/evaluations.php
// ============================================================
session_start();
define('IMS_ROOT', dirname(__DIR__));
$pageTitle = 'Evaluations';
require_once IMS_ROOT . '/includes/header.php';

$db = getDB();

// Summary averages across all questions
$avgs = $db->query("
    SELECT
        ROUND(AVG(q1),2) AS a1, ROUND(AVG(q2),2) AS a2,
        ROUND(AVG(q3),2) AS a3, ROUND(AVG(q4),2) AS a4,
        ROUND(AVG(q5),2) AS a5, ROUND(AVG(q6),2) AS a6,
        ROUND(AVG(q7),2) AS a7, ROUND(AVG(q8),2) AS a8,
        ROUND(AVG(overall_rating),2) AS avg_overall,
        COUNT(*) AS total
    FROM evaluations
")->fetch();

// Top rated course (min 2 responses)
$topRated = $db->query("
    SELECT c.code, c.title,
           COUNT(ev.id) AS responses,
           ROUND(AVG(ev.overall_rating),1) AS avg_rating,
           ROUND(AVG(ev.q2),1) AS trainer_score
    FROM evaluations ev
    JOIN courses c ON c.id=ev.course_id
    GROUP BY ev.course_id
    HAVING responses >= 2
    ORDER BY avg_rating DESC, responses DESC
    LIMIT 1
")->fetch();

// Top 12 for chart
$byCourseChart = $db->query("
    SELECT c.code, c.title,
           COUNT(ev.id) AS responses,
           ROUND(AVG(ev.overall_rating),1) AS avg_rating,
           ROUND(AVG(ev.q2),1) AS trainer_score
    FROM evaluations ev
    JOIN courses c ON c.id=ev.course_id
    GROUP BY ev.course_id
    ORDER BY responses DESC, avg_rating DESC
    LIMIT 12
")->fetchAll();

// Paginate the course breakdown table
$coursePerPage = 25;
$coursePage = max(1, (int)($_GET['cp'] ?? 1));
$courseOffset = ($coursePage - 1) * $coursePerPage;

$courseTotal = $db->query("SELECT COUNT(DISTINCT course_id) FROM evaluations")->fetchColumn();
$coursePages = ceil($courseTotal / $coursePerPage);

$byCoursePaged = $db->prepare("
    SELECT c.code, c.title,
           COUNT(ev.id) AS responses,
           ROUND(AVG(ev.overall_rating),1) AS avg_rating,
           ROUND(AVG(ev.q2),1) AS trainer_score
    FROM evaluations ev
    JOIN courses c ON c.id=ev.course_id
    GROUP BY ev.course_id
    ORDER BY responses DESC, avg_rating DESC
    LIMIT ? OFFSET ?
");
$byCoursePaged->execute([$coursePerPage, $courseOffset]);
$byCoursePaged = $byCoursePaged->fetchAll();

// Filters
$courseF = $_GET['course_id'] ?? '';
$where = ['1=1']; $params = [];
if ($courseF) { $where[] = "ev.course_id=?"; $params[] = $courseF; }
$whereStr = implode(' AND ', $where);

$perPage = 10; $page = max(1,(int)($_GET['p']??1)); $offset = ($page-1)*$perPage;
$total = $db->prepare("SELECT COUNT(*) FROM evaluations ev WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();
$pages = ceil($total/$perPage);

$stmt = $db->prepare("
    SELECT ev.*, p.full_name, c.title AS course_title, c.code
    FROM evaluations ev
    JOIN participants p ON p.id=ev.participant_id
    JOIN courses c ON c.id=ev.course_id
    WHERE $whereStr
    ORDER BY ev.submitted_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$evals = $stmt->fetchAll();

$allCourses = $db->query("SELECT id, code, title FROM courses ORDER BY code")->fetchAll();

$questions = [
    'q1'=>'Content relevance','q2'=>'Trainer knowledge','q3'=>'Delivery clarity',
    'q4'=>'Training materials','q5'=>'Facilities','q6'=>'Duration',
    'q7'=>'Administration','q8'=>'Would recommend'
];

// JS data for chart
$qLabels = json_encode(array_values($questions));
$qAvgs   = json_encode(array_map(fn($k) => (float)($avgs[$k] ?? 0), array_keys($questions)));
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
  .grid-2 { grid-template-columns:1fr !important; }
  .filter-bar .form-control[style*="width"] { width:100% !important; }
}
@media (max-width:480px) {
  .kpi-grid { grid-template-columns:1fr !important; }
  .data-table { font-size:11px; }
}
</style>

<div class="breadcrumb reveal-y"><a href="/ims/index.php">Dashboard</a> <span class="sep">›</span> Evaluations</div>
<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>Training Evaluations</h1>
        <p><?= $avgs['total'] ?> evaluation<?= $avgs['total']!=1?'s':'' ?> submitted by participants</p>
    </div>
</div>

<!-- Summary KPIs -->
<div class="kpi-grid mb-24 reveal-y delay-2">
    <div class="kpi-card">
        <div class="kpi-icon orange"><i class="fa fa-star"></i></div>
        <div class="kpi-body">
            <div class="kpi-value"><?= $avgs['avg_overall'] ?? '—' ?><span style="font-size:14px;font-weight:400;color:var(--text-muted)">/5</span></div>
            <div class="kpi-label">Overall Rating</div>
            <div class="kpi-sub"><?= $avgs['total'] ?> responses</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon blue"><i class="fa fa-chalkboard-user"></i></div>
        <div class="kpi-body">
            <div class="kpi-value"><?= $avgs['a2'] ?? '—' ?><span style="font-size:14px;font-weight:400;color:var(--text-muted)">/5</span></div>
            <div class="kpi-label">Trainer Rating</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fa fa-book-open"></i></div>
        <div class="kpi-body">
            <div class="kpi-value"><?= $avgs['a1'] ?? '—' ?><span style="font-size:14px;font-weight:400;color:var(--text-muted)">/5</span></div>
            <div class="kpi-label">Content Relevance</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon yellow"><i class="fa fa-thumbs-up"></i></div>
        <div class="kpi-body">
            <div class="kpi-value"><?= $avgs['a8'] ?? '—' ?><span style="font-size:14px;font-weight:400;color:var(--text-muted)">/5</span></div>
            <div class="kpi-label">Would Recommend</div>
        </div>
    </div>
</div>

<!-- Top Rated Course Hero -->
<?php if ($topRated): ?>
<div class="card mb-24 reveal-y delay-3" style="background:linear-gradient(135deg,#1A1F3C,#2D2A6E);border:0;color:#fff;overflow:hidden;position:relative">
    <div style="position:absolute;top:-40%;right:-10%;width:50%;height:120%;background:radial-gradient(ellipse,rgba(232,93,4,0.1) 0%,transparent 70%);pointer-events:none"></div>
    <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;position:relative;z-index:1">
        <div>
            <div style="font-size:0.72rem;text-transform:uppercase;letter-spacing:0.1em;color:rgba(255,255,255,0.5);font-weight:700;margin-bottom:4px"><i class="fa fa-crown" style="color:#F59E0B;margin-right:6px"></i>Top Rated Programme</div>
            <div style="font-size:1.3rem;font-weight:800;margin-bottom:2px"><?= htmlspecialchars($topRated['title']) ?></div>
            <div style="font-size:0.85rem;color:rgba(255,255,255,0.55)"><?= htmlspecialchars($topRated['code']) ?></div>
        </div>
        <div style="display:flex;align-items:center;gap:24px;flex-wrap:wrap">
            <div style="text-align:center">
                <div style="font-size:2.2rem;font-weight:800;color:#F59E0B;line-height:1"><?= $topRated['avg_rating'] ?></div>
                <div style="font-size:0.8rem;color:rgba(255,255,255,0.5)">/ 5 rating</div>
                <div style="display:flex;gap:2px;margin-top:4px;justify-content:center">
                    <?php for($s=1;$s<=5;$s++): ?>
                    <i class="fa fa-star" style="font-size:12px;color:<?= $s<=$topRated['avg_rating']?'#F59E0B':'rgba(255,255,255,0.15)' ?>"></i>
                    <?php endfor; ?>
                </div>
            </div>
            <div style="text-align:center;padding:0 16px;border-left:1px solid rgba(255,255,255,0.1)">
                <div style="font-size:1.6rem;font-weight:800;color:var(--orange);line-height:1"><?= $topRated['responses'] ?></div>
                <div style="font-size:0.8rem;color:rgba(255,255,255,0.5)">responses</div>
            </div>
            <div style="text-align:center;padding:0 16px;border-left:1px solid rgba(255,255,255,0.1)">
                <div style="font-size:1.6rem;font-weight:800;color:#10B981;line-height:1"><?= $topRated['trainer_score'] ?></div>
                <div style="font-size:0.8rem;color:rgba(255,255,255,0.5)">trainer rating</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Charts row -->
<div class="grid-2 mb-24 reveal-y delay-3">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fa fa-chart-radar"></i> Average Scores by Question</div></div>
        <div class="card-body">
            <div style="height:240px;position:relative"><canvas id="qChart"></canvas></div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fa fa-chart-bar"></i> By Course (Avg Rating)</div></div>
        <div class="card-body">
            <div style="height:240px;position:relative"><canvas id="courseChart"></canvas></div>
        </div>
    </div>
</div>

<!-- Course breakdown table -->
<div class="card mb-24 reveal-y delay-4">
    <div class="card-header"><div class="card-title"><i class="fa fa-table"></i> Course Breakdown</div></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>#</th><th>Course</th><th>Responses</th><th>Overall Rating</th><th>Trainer Rating</th><th class="col-optional">Rating Bar</th></tr></thead>
            <tbody>
            <?php if (empty($byCoursePaged)): ?>
            <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-muted)">No evaluations submitted yet.</td></tr>
            <?php else: ?>
            <?php foreach ($byCoursePaged as $i => $bc): ?>
            <tr>
                <td class="col-num"><?= $courseOffset + $i + 1 ?></td>
                <td><div class="fw-600"><?= htmlspecialchars($bc['code']) ?></div><div class="fs-12 text-muted truncate" style="max-width:150px"><?= htmlspecialchars($bc['title']) ?></div></td>
                <td><span class="badge badge-blue"><?= $bc['responses'] ?></span></td>
                <td>
                    <div class="d-flex align-center gap-8">
                        <?php for($s=1;$s<=5;$s++): ?>
                        <i class="fa fa-star" style="font-size:12px;color:<?= $s<=$bc['avg_rating']?'#F59E0B':'#E4E8F0' ?>"></i>
                        <?php endfor; ?>
                        <span class="fw-600"><?= $bc['avg_rating'] ?></span>
                    </div>
                </td>
                <td class="fw-600"><?= $bc['trainer_score'] ?>/5</td>
                <td class="col-optional" style="min-width:120px">
                    <div style="height:6px;background:var(--border);border-radius:3px">
                        <div style="height:100%;width:<?= ($bc['avg_rating']/5)*100 ?>%;background:var(--orange);border-radius:3px"></div>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($coursePages > 1): ?>
    <div class="card-body" style="padding-top:0;border-top:1px solid var(--border)">
        <div class="pagination">
            <?php for ($i=1; $i<=$coursePages; $i++): ?>
            <a href="?cp=<?= $i ?>&p=<?= $page ?><?= $courseF ? '&course_id='.urlencode($courseF) : '' ?>"
               class="page-btn <?= $i===$coursePage?'active':'' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Individual responses -->
<div class="card reveal-y delay-4">
    <div class="card-header">
        <div class="card-title"><i class="fa fa-comments"></i> Individual Responses</div>
        <form method="GET" style="display:flex;gap:8px;align-items:center">
            <select name="course_id" class="form-control" style="width:180px" onchange="this.form.submit()">
                <option value="">All Courses</option>
                <?php foreach($allCourses as $co): ?>
                <option value="<?= $co['id'] ?>" <?= $courseF==$co['id']?'selected':'' ?>><?= htmlspecialchars($co['code']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($courseF): ?><a href="evaluations.php" class="btn btn-secondary btn-sm"><i class="fa fa-xmark"></i></a><?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>#</th><th>Participant</th><th>Course</th><th>Overall</th><th>Q1</th><th>Q2</th><th class="col-optional">Q3</th><th class="col-optional">Q4</th><th>Submitted</th><th style="text-align:center">Details</th></tr>
            </thead>
            <tbody>
            <?php if (empty($evals)): ?>
            <tr><td colspan="10"><div class="empty-state"><i class="fa fa-star-half-stroke"></i><h3>No evaluations yet</h3><p>Participants submit evaluations after completing a course.</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($evals as $i => $ev): ?>
            <tr>
                <td class="col-num"><?= $offset+$i+1 ?></td>
                <td class="fw-600"><?= htmlspecialchars($ev['full_name']) ?></td>
                <td><span class="fw-600"><?= htmlspecialchars($ev['code']) ?></span></td>
                <td>
                    <div class="d-flex align-center gap-4">
                        <?php for($s=1;$s<=5;$s++): ?>
                        <i class="fa fa-star" style="font-size:11px;color:<?= $s<=$ev['overall_rating']?'#F59E0B':'#E4E8F0' ?>"></i>
                        <?php endfor; ?>
                    </div>
                </td>
                <td><?= $ev['q1'] ?></td>
                <td><?= $ev['q2'] ?></td>
                <td class="col-optional"><?= $ev['q3'] ?></td>
                <td class="col-optional"><?= $ev['q4'] ?></td>
                <td class="fs-12 text-muted"><?= date('d M Y', strtotime($ev['submitted_at'])) ?></td>
                <td style="text-align:center">
                    <button class="btn btn-icon btn-secondary" onclick="showDetail(<?= htmlspecialchars(json_encode($ev)) ?>)" title="View full response">
                        <i class="fa fa-eye"></i>
                    </button>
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
            <a href="?p=<?= $i ?>&cp=<?= $coursePage ?><?= $courseF ? '&course_id='.urlencode($courseF) : '' ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Detail modal -->
<div class="modal-backdrop" id="modalDetail">
    <div class="modal" style="max-width:580px">
        <div class="modal-header">
            <div class="modal-title"><i class="fa fa-star-half-stroke" style="color:var(--orange);margin-right:8px"></i>Full Evaluation Response</div>
            <button class="modal-close"><i class="fa fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="detailBody"></div>
    </div>
</div>

<script>
const qLabels = <?= $qLabels ?>;
const qAvgs   = <?= $qAvgs ?>;
const orange='#E85D04', navy='#1A1F3C', muted='#9CA3AF';

// Escape HTML to prevent XSS
function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// Scores by question bar chart
new Chart(document.getElementById('qChart'), {
    type: 'bar',
    data: { labels: qLabels, datasets: [{ data: qAvgs, backgroundColor: orange, borderRadius: 5 }] },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { color: muted, font: { size: 10 } } },
            y: { min: 0, max: 5, grid: { color: '#F0F2F8' }, ticks: { color: muted, font: { size: 11 }, stepSize: 1 } }
        }
    }
});

// Course rating chart
const courseLabels = <?= json_encode(array_column($byCourseChart,'code')) ?>;
const courseRatings= <?= json_encode(array_column($byCourseChart,'avg_rating')) ?>;
new Chart(document.getElementById('courseChart'), {
    type: 'bar',
    data: { labels: courseLabels, datasets: [{ data: courseRatings, backgroundColor: navy, borderRadius: 5 }] },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { color: muted, font: { size: 10 } } },
            y: { min: 0, max: 5, grid: { color: '#F0F2F8' }, ticks: { color: muted, font: { size: 11 }, stepSize: 1 } }
        }
    }
});

const qFull = {
    q1:'Content relevance to work/needs',q2:'Trainer knowledge & preparation',
    q3:'Clarity of delivery',q4:'Helpfulness of materials',
    q5:'Facilities & equipment',q6:'Appropriateness of duration',
    q7:'Registration & administration',q8:'Would recommend to colleagues'
};

function showDetail(ev) {
    let html = `<div style="background:var(--surface2);border-radius:10px;padding:14px;margin-bottom:16px">
        <div class="fw-600" style="font-size:15px;color:var(--navy);margin-bottom:2px">${escapeHtml(ev.full_name)}</div>
        <div class="fs-12 text-muted">${escapeHtml(ev.code)} &nbsp;·&nbsp; Submitted ${escapeHtml(ev.submitted_at)}</div>
    </div>
    <div style="margin-bottom:14px">
        <div class="fw-600 fs-12" style="text-transform:uppercase;letter-spacing:.06em;color:var(--orange);margin-bottom:8px">Question Scores</div>`;
    for (const [k, label] of Object.entries(qFull)) {
        const val = parseInt(ev[k]) || 0;
        const clampedVal = Math.max(0, Math.min(5, val));
        html += `<div style="display:flex;align-items:center;gap:10px;padding:6px 0;border-bottom:1px solid var(--border)">
            <div style="flex:1;font-size:12px;color:var(--text)">${escapeHtml(label)}</div>
            <div style="display:flex;gap:2px">${'<i class="fa fa-star" style="font-size:11px;color:#F59E0B"></i>'.repeat(clampedVal)}${'<i class="fa fa-star" style="font-size:11px;color:#E4E8F0"></i>'.repeat(5-clampedVal)}</div>
            <div class="fw-600 fs-12" style="width:20px;text-align:right">${clampedVal}</div>
        </div>`;
    }
    html += `</div>`;
    if (ev.comments) html += `<div style="margin-bottom:12px"><div class="fw-600 fs-12 text-orange" style="margin-bottom:4px">Comments</div><div class="fs-13" style="color:var(--text);line-height:1.6">${escapeHtml(ev.comments)}</div></div>`;
    if (ev.suggestions) html += `<div><div class="fw-600 fs-12 text-orange" style="margin-bottom:4px">Suggestions</div><div class="fs-13" style="color:var(--text);line-height:1.6">${escapeHtml(ev.suggestions)}</div></div>`;
    document.getElementById('detailBody').innerHTML = html;
    document.getElementById('modalDetail').classList.add('open');
}
document.querySelectorAll('.modal-close,[data-modal-close]').forEach(b=>b.addEventListener('click',()=>b.closest('.modal-backdrop').classList.remove('open')));
document.querySelectorAll('.modal-backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open')}));
</script>

</div></div>
<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
