<?php
// ============================================================
// IMS v2 — Evaluation Form  |  portal/evaluation.php
// ============================================================
session_start();
define('IMS_ROOT', dirname(__DIR__));
$pageTitle = 'Training Evaluation';
require_once IMS_ROOT . '/includes/security.php';
require_once IMS_ROOT . '/includes/db.php';
require_once IMS_ROOT . '/includes/auth.php';

$pid   = currentParticipantId();
$db    = getDB();
$regId = (int)($_GET['reg_id'] ?? 0);

// Get eligible course for eval
$regData = null;
if ($regId) {
    $s = $db->prepare("
        SELECT r.*, c.title AS course_title, c.code
        FROM registrations r JOIN courses c ON c.id=r.course_id
        JOIN enrolments e ON e.registration_id=r.id
        WHERE r.id=? AND r.participant_id=? AND e.result='Pass'
    ");
    $s->execute([$regId, $pid]);
    $regData = $s->fetch();
    if (!$regData) { setFlash('error','Course not eligible for evaluation.'); header('Location: /ims/portal/my_courses.php'); exit; }

    // Already submitted?
    $done = $db->prepare("SELECT COUNT(*) FROM evaluations WHERE registration_id=?");
    $done->execute([$regId]); $done = $done->fetchColumn();
    if ($done) { setFlash('error','You have already submitted an evaluation for this course.'); header('Location: /ims/portal/my_courses.php'); exit; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfValidate();
    $rId = (int)$_POST['reg_id'];

    // verify again
    $s2 = $db->prepare("SELECT course_id FROM registrations WHERE id=? AND participant_id=?");
    $s2->execute([$rId, $pid]); 
    $row2 = $s2->fetch();
    
    if (!$row2) { 
        setFlash('error','Invalid submission.'); 
        header('Location: /ims/portal/evaluation.php'); 
        exit; 
    }
    
    // Validate advanced course response
    $advanced = $_POST['advanced_course'] ?? '';

     if (!in_array($advanced, ['Yes', 'Maybe', 'No'], true)) {
        setFlash('error', 'Please select an option for the advanced training question.');
        header('Location: /ims/portal/evaluation.php?reg_id=' . $rId);
        exit;
    }

    $data = [
        ':pid'  => $pid,
        ':cid'  => $row2['course_id'],
        ':rid'  => $rId,
        ':q1'   => (int)$_POST['q1'],
        ':q2'   => (int)$_POST['q2'],
        ':q3'   => (int)$_POST['q3'],
        ':q4'   => (int)$_POST['q4'],
        ':q5'   => (int)$_POST['q5'],
        ':q6'   => (int)$_POST['q6'],
        ':q7'   => (int)$_POST['q7'],
        ':q8'   => (int)$_POST['q8'],
        ':ovr'  => (int)$_POST['overall_rating'],
        ':com'  => trim($_POST['comments'] ?? ''),
        ':sug'  => trim($_POST['suggestions'] ?? ''),
        ':interest' => trim($_POST['future_interest'] ?? ''),
        ':advanced' => $advanced
    ];
    $db->prepare("
        INSERT INTO evaluations (
            participant_id,
            course_id,
            registration_id,
            q1,
            q2,
            q3,
            q4,
            q5,
            q6,
            q7,
            q8,
            overall_rating,
            comments,
            suggestions,
            future_interest,
            advanced_course
        ) 
        VALUES (
            :pid,
            :cid,
            :rid,
            :q1,
            :q2,
            :q3,
            :q4,
            :q5,
            :q6,
            :q7,
            :q8,
            :ovr,
            :com,
            :sug,
            :interest,
            :advanced
        )
    ")->execute($data);
    logActivity('SUBMIT_EVAL','evaluations',$db->lastInsertId(),'Course '.$row2['course_id'],currentUserId());
    setFlash('success','Thank you! Your evaluation has been submitted.');
    header('Location: /ims/portal/my_courses.php'); exit;
}

require_once IMS_ROOT . '/includes/portal_header.php';

// All eligible courses (passed, no eval yet)
$eligible = $db->prepare("
    SELECT r.id AS reg_id, c.title, c.code, r.intake_date
    FROM registrations r JOIN courses c ON c.id=r.course_id
    JOIN enrolments e ON e.registration_id=r.id
    LEFT JOIN evaluations ev ON ev.registration_id=r.id
    WHERE r.participant_id=? AND e.result='Pass' AND ev.id IS NULL
    ORDER BY r.intake_date DESC
");
$eligible->execute([$pid]); $eligible = $eligible->fetchAll();

$questions = [
    'q1' => 'The course content was relevant to my work/needs.',
    'q2' => 'The trainer was knowledgeable and well-prepared.',
    'q3' => 'The training delivery was clear and easy to understand.',
    'q4' => 'The training materials (handouts, slides) were helpful.',
    'q5' => 'The training facilities and equipment were adequate.',
    'q6' => 'The duration of the training was appropriate.',
    'q7' => 'The registration and administration process was smooth.',
    'q8' => 'I would recommend this course to my colleagues.',
];
?>

<div class="portal-section-shell">
<div class="portal-section-panel">

<div class="breadcrumb reveal-y"><a href="/ims/portal/dashboard.php">Dashboard</a> <span class="sep">›</span> <a href="/ims/portal/my_courses.php">My Courses</a> <span class="sep">›</span> Evaluation</div>
<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>Training Evaluation</h1>
        <p>Your feedback helps CENTEXS improve our ITOP programme</p>
    </div>
</div>

<div class="reveal-y delay-2">
<?php if (!$regId && !empty($eligible)): ?>
<!-- SELECT COURSE TO EVALUATE -->
<div class="card" style="max-width:640px">
    <div class="card-header"><div class="card-title"><i class="fa fa-star-half-stroke"></i> Select Course to Evaluate</div></div>
    <div class="card-body">
        <div style="display:flex;flex-direction:column;gap:10px">
            <?php foreach ($eligible as $el): ?>
            <a href="?reg_id=<?= $el['reg_id'] ?>" style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border:1.5px solid var(--border);border-radius:10px;transition:.15s" onmouseover="this.style.borderColor='var(--orange)'" onmouseout="this.style.borderColor='var(--border)'">
                <div>
                    <div class="fw-600"><?= htmlspecialchars($el['code']) ?> — <?= htmlspecialchars($el['title']) ?></div>
                    <div class="fs-12 text-muted"><?= date('d M Y', strtotime($el['intake_date'])) ?></div>
                </div>
                <i class="fa fa-arrow-right" style="color:var(--orange)"></i>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php elseif (!$regId): ?>
<div class="card"><div class="empty-state"><i class="fa fa-star"></i><h3>No pending evaluations</h3><p>Complete a course first to submit an evaluation.</p></div></div>

<?php else: ?>
<!-- EVALUATION FORM -->
<div class="grid-2" style="align-items:flex-start">
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa fa-star-half-stroke"></i> Evaluation Form</div>
        </div>
        <div class="card-body">
            <!-- Course banner -->
            <div style="background:var(--orange-dim);border:1px solid rgba(232,93,4,.2);border-radius:10px;padding:14px;margin-bottom:22px">
                <div class="fs-12 fw-600 text-orange" style="margin-bottom:4px;text-transform:uppercase;letter-spacing:.06em">Evaluating</div>
                <div class="fw-600" style="font-size:15px;color:var(--navy)"><?= htmlspecialchars($regData['course_title']) ?></div>
                <div class="fs-12 text-muted"><?= htmlspecialchars($regData['code']) ?> &nbsp;·&nbsp; <?= date('d M Y', strtotime($regData['intake_date'])) ?></div>
            </div>

            <form method="POST" id="evalForm">
                <?= csrfField() ?>
                <input type="hidden" name="reg_id" value="<?= $regId ?>">

                <p class="fs-13 text-muted mb-16" style="margin-bottom:16px">
                    Rate each statement from <strong>1 (Strongly Disagree)</strong> to <strong>5 (Strongly Agree)</strong>:
                </p>

                <?php foreach ($questions as $qKey => $qText): ?>
                <div style="margin-bottom:20px">
                    <div class="fw-600 fs-13" style="margin-bottom:10px"><?= $qText ?></div>
                    <div style="display:flex;gap:8px">
                        <?php for ($r=1; $r<=5; $r++): ?>
                        <label style="flex:1;cursor:pointer">
                            <input type="radio" name="<?= $qKey ?>" value="<?= $r ?>" required style="display:none" class="rating-input" data-q="<?= $qKey ?>">
                            <div class="rating-btn" data-q="<?= $qKey ?>" data-val="<?= $r ?>" style="border:2px solid var(--border);border-radius:8px;padding:8px 4px;text-align:center;font-size:13px;font-weight:700;color:var(--text-muted);transition:.15s;cursor:pointer" onclick="selectRating('<?= $qKey ?>',<?= $r ?>)">
                                <?= $r ?>
                            </div>
                        </label>
                        <?php endfor; ?>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--text-light);margin-top:3px;padding:0 2px">
                        <span>Strongly Disagree</span><span>Strongly Agree</span>
                    </div>
                </div>
                <?php endforeach; ?>

                <div style="margin:24px 0 16px;padding-top:16px;border-top:1px solid var(--border)">
                    <div class="fw-600 fs-13" style="margin-bottom:10px">
                        Overall Rating
                    </div>
                    
                    <div class="fs-12 text-muted" style="margin-bottom:14px">
                        How would you rate this training overall?
                    </div>

                    <div style="display:flex;gap:10px;justify-content:center">
                        <?php for ($r=1; $r<=5; $r++): ?>
                        <label style="cursor:pointer;text-align:center;display:flex;flex-direction:column;align-items:center;gap:6px;flex:1;min-width:80px;max-width:100px">
                            <input type="radio" name="overall_rating" value="<?= $r ?>" required style="display:none" class="rating-input" data-q="overall">
                            <div onclick="selectRating('overall',<?= $r ?>)" data-q="overall" data-val="<?= $r ?>" class="rating-btn" style="width:48px;height:48px;border:2px solid var(--border);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;transition:.15s;cursor:pointer">
                                ★
                            </div>
                            <div class="fs-12 text-muted" style="margin-top:3px;line-height:1.2"><?= ['','Poor','Fair','Good','Very Good','Excellent'][$r] ?></div>
                        </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- FUTURE TRAINING INTEREST -->
                <div style="margin:24px 0 16px;padding-top:16px;border-top:1px solid var(--border)">
                <div class="fw-600 fs-13" style="margin-bottom:14px">
                    Future Training &amp; Development
                </div>

                <div class="form-group">
                <label>
                    What other training topics, skills, or courses would you be interested in attending in the future?
                    <span class="fs-11 text-muted" style="font-weight:400"></span>
                </label>

        <textarea
            name="future_interest"
            class="form-control"
            rows="3"
            placeholder="Please list any topics, skills, or courses you would be interested in."
            maxlength="600"
        ></textarea>
    </div>

<div class="form-group">
    <label>
        Would you be interested in attending an advanced version of this training?
        <span class="fs-11 text-muted" style="font-weight:400"></span>
    </label>

    <div style="display:flex;gap:10px;margin-top:10px">

        <?php foreach (['Yes', 'Maybe', 'No'] as $option): ?>
        <label
            style="
                flex:1;
                cursor:pointer;
                position:relative;
            "
        >
            <input
                type="radio"
                name="advanced_course"
                value="<?= $option ?>"
                required
                class="interest-radio"
                style="position:absolute;opacity:0;pointer-events:none"
            >

            <div
                class="interest-option"
                data-value="<?= $option ?>"
                style="
                    border:2px solid var(--border);
                    border-radius:8px;
                    padding:10px 8px;
                    text-align:center;
                    font-size:13px;
                    font-weight:600;
                    color:var(--text-muted);
                    transition:.15s;
                    cursor:pointer;
                    background:transparent;
                "
            >
                <?= $option ?>
            </div>
        </label>
        <?php endforeach; ?>

    </div>
</div>

                <div class="form-group">
                    <label>
                        Comments &amp; Feedback
                        <span class="fs-11 text-muted" style="font-weight:400"></span>
                    </label>

                    <textarea 
                        name="comments" 
                        class="form-control" 
                        rows="3" 
                        placeholder="What did you like most about the training?" 
                        maxlength="600"
                    ></textarea>
                </div>

                <div class="form-group">
                    <label>
                        Suggestions for Improvement
                    </label>
                    
                    <textarea 
                        name="suggestions" 
                        class="form-control" 
                        rows="3" 
                        placeholder="What aspects of this training could be improved?" 
                        maxlength="600"
                    ></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px">
                    <i class="fa fa-paper-plane"></i> Submit Evaluation
                </button>
            </form>
        </div>
    </div>

    <!-- Info panel -->
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fa fa-circle-info"></i> Why Your Feedback Matters</div></div>
        <div class="card-body">
            <p class="fs-13 text-muted" style="line-height:1.7;margin-bottom:16px">
                Your evaluation helps CENTEXS continuously improve the ITOP programme to better serve Sarawak's workforce development needs.
            </p>
            <?php $pts=[['fa-chart-line','Improve Quality','Responses are analysed to improve course content and delivery.'],['fa-user-graduate','Better Trainers','Trainer feedback helps us develop facilitator skills.'],['fa-star','Future Courses','Your suggestions shape what courses we develop next.']]; ?>
            <?php foreach ($pts as $pt): ?>
            <div style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--border)">
                <div style="width:36px;height:36px;background:var(--orange-dim);border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0"><i class="fa <?= $pt[0] ?>" style="color:var(--orange)"></i></div>
                <div><div class="fw-600 fs-13"><?= $pt[1] ?></div><div class="fs-12 text-muted"><?= $pt[2] ?></div></div>
            </div>
            <?php endforeach; ?>
            <div style="margin-top:16px;background:var(--green-dim);border:1px solid #A7F3D0;border-radius:10px;padding:12px;font-size:12px;color:#065F46;display:flex;gap:8px;align-items:flex-start">
                <i class="fa fa-lock" style="margin-top:2px;flex-shrink:0"></i>
                <span>Your evaluation is <strong>confidential</strong>. Only aggregate data is shared with trainers and programme managers.</span>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
</div><!-- .reveal-y -->

<script>
function selectRating(q, val) {
    // Update radio
    document.querySelectorAll(`input[name="${q}"]`).forEach(r => r.checked = (r.value == val));
    
    // Update button styles
    document.querySelectorAll(`.rating-btn[data-q="${q}"]`).forEach(btn => {
        const v = parseInt(btn.dataset.val);

        if (v <= val) {
            btn.style.borderColor = 'var(--orange)';
            btn.style.background  = 'var(--orange-dim)';
            btn.style.color       = 'var(--orange)';
        } else {
            btn.style.borderColor = 'var(--border)';
            btn.style.background  = 'transparent';
            btn.style.color       = 'var(--text-muted)';
        }
    });
}

// Future training interest selection
document.querySelectorAll('.interest-radio').forEach(radio => {
    radio.addEventListener('change', function() {

        document.querySelectorAll('.interest-option').forEach(option => {
            option.style.borderColor = 'var(--border)';
            option.style.background = 'transparent';
            option.style.color = 'var(--text-muted)';
        });

        const selected = this.parentElement.querySelector('.interest-option');

        selected.style.borderColor = 'var(--orange)';
        selected.style.background = 'var(--orange-dim)';
        selected.style.color = 'var(--orange)';
    });
});

</script>

</div><!-- .portal-section-panel -->
</div><!-- .portal-section-shell -->

<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
