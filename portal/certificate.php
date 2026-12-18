<?php
// ============================================================
// IMS v2 — Certificate Viewer & Print  |  portal/certificate.php
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
require_once IMS_ROOT . '/includes/auth.php';
requireParticipant();
require_once IMS_ROOT . '/includes/db.php';
$pageTitle = 'My Certificates';
require_once IMS_ROOT . '/includes/portal_header.php';

$pid = currentParticipantId();
$db  = getDB();

// Get the latest certificate template.
// For the official design, footer_text is reused as the editable
// congratulation paragraph. The other visual text remains fixed.
$tpl = $db->query("SELECT * FROM cert_templates ORDER BY id DESC LIMIT 1")->fetch() ?: [];

$defaultCongratulationText = "Congratulations on your active participation in this programme,
which has equipped you with valuable knowledge and practical skills
relevant to the course content, learning outcomes, and industry applications.";

function certificateTemplateHex(?string $value, string $fallback): string
{
    $value = strtoupper(trim((string)$value));
    return preg_match('/^#[0-9A-F]{6}$/', $value) ? $value : $fallback;
}

$templateBackground = certificateTemplateHex(
    $tpl['bg_color'] ?? '#FFFFFF',
    '#FFFFFF'
);
$templateAccent = certificateTemplateHex(
    $tpl['border_color'] ?? '#F0F0F0',
    '#F0F0F0'
);
$templateHeading = certificateTemplateHex(
    $tpl['header_color'] ?? '#000000',
    '#000000'
);

if ($templateHeading === '#1A1F3C') {
    $templateHeading = '#000000';
}
// Use black for previous official/test accent values.
// Other colours deliberately saved later by the admin are still respected.
if (in_array($templateAccent, ['#E85D04', '#FFFFFF', '#702433', '#000000'], true)) {
    $templateAccent = '#F0F0F0';
}

$templateFontFamily = (($tpl['font_style'] ?? 'sans-serif') === 'serif')
    ? "'Times New Roman', Georgia, serif"
    : "Arial, Helvetica, sans-serif";

$congratulationText = trim((string)($tpl['footer_text'] ?? ''));
$normalizedCongratulationText = preg_replace('/\s+/', ' ', $congratulationText) ?? '';

// Use the new general wording when the database still contains:
// - the old CENTEXS footer,
// - the previous AI-specific wording,
// - or a shortened/truncated version of the old "program..." paragraph.
$isLegacyCongratulationText =
    $congratulationText === '' ||
    stripos($normalizedCongratulationText, 'CENTEXS —') === 0 ||
    stripos($normalizedCongratulationText, 'CENTEXS -') === 0 ||
    stripos(
        $normalizedCongratulationText,
        'Congratulations on your active participation in this program'
    ) === 0 ||
    stripos($normalizedCongratulationText, 'Artificial Intelligence (AI)') !== false;

if ($isLegacyCongratulationText) {
    $congratulationText = $defaultCongratulationText;
}

// If a specific certificate is requested.
$regId     = (int)($_GET['reg_id'] ?? 0);
$printMode = $regId > 0;

// Verify ownership and retrieve the participant/course information.
$printData = null;
if ($printMode) {
    $stmt = $db->prepare("
        SELECT e.*,
               r.intake_date,
               r.reg_no,
               p.full_name,
               c.title AS course_title
        FROM enrolments e
        JOIN registrations r ON r.id = e.registration_id
        JOIN participants p ON p.id = r.participant_id
        JOIN courses c ON c.id = r.course_id
        WHERE r.id = ?
          AND r.participant_id = ?
          AND e.cert_issued = 1
    ");
    $stmt->execute([$regId, $pid]);
    $printData = $stmt->fetch();

    if (!$printData) {
        setFlash('error', 'Certificate not found or not yet issued.');
        header('Location: /ims/portal/certificate.php');
        exit;
    }
}

// All certificates issued to this participant.
$allCerts = $db->prepare("
    SELECT e.cert_no,
           e.cert_issued,
           e.result,
           r.intake_date,
           r.id AS reg_id,
           c.title,
           c.code
    FROM enrolments e
    JOIN registrations r ON r.id = e.registration_id
    JOIN courses c ON c.id = r.course_id
    WHERE r.participant_id = ?
      AND e.cert_issued = 1
    ORDER BY e.enrolled_at DESC
");
$allCerts->execute([$pid]);
$allCerts = $allCerts->fetchAll();

// Convert certificate text to uppercase safely.
function certificateUpper(string $value): string
{
    return function_exists('mb_strtoupper')
        ? mb_strtoupper($value, 'UTF-8')
        : strtoupper($value);
}

// Format one registration date consistently for both the card and certificate.
function certificateDisplayDate(?string $date): string
{
    $date = trim((string)$date);
    if ($date === '') {
        return '';
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return '';
    }

    return date('d F Y', $timestamp);
}

// The printed certificate uses the same date source and date value.
// CSS changes the text to uppercase on the certificate.
function certificateDate(array $data): string
{
    return certificateDisplayDate($data['intake_date'] ?? '');
}

if ($printMode && $printData) {
    $participantName = certificateUpper(trim((string)$printData['full_name']));
    $courseTitle     = certificateUpper(trim((string)$printData['course_title']));
    $courseDate      = certificateDate($printData);
}
?>

<div class="portal-section-shell">
<div class="portal-section-panel">

<div class="breadcrumb reveal-y">
    <a href="/ims/portal/dashboard.php">Dashboard</a>
    <span class="sep">›</span>
    My Certificates
</div>

<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>My Certificates</h1>
        <p>View and print your ITOP training certificates</p>
    </div>
</div>

<div class="reveal-y delay-2">
<?php if ($printMode && $printData): ?>

<!-- ====================================================
     CERTIFICATE PRINT VIEW
     ==================================================== -->
<div class="no-print certificate-actions">
    <a href="/ims/portal/certificate.php" class="btn btn-secondary">
        <i class="fa fa-arrow-left"></i> Back to All Certs
    </a>

    <button type="button" onclick="window.print()" class="btn btn-primary">
        <i class="fa fa-print"></i> Print Certificate
    </button>

    <span class="fs-12 text-muted align-center d-flex">
        <i class="fa fa-info-circle" style="margin-right:5px"></i>
        Use browser Print → Save as PDF for a digital copy
    </span>
</div>

<!-- Official A4 portrait certificate -->
<div
    id="certificate"
    class="official-certificate"
    style="
        --certificate-background: <?= htmlspecialchars($templateBackground) ?>;
        --certificate-accent: <?= htmlspecialchars($templateAccent) ?>;
        --certificate-heading: <?= htmlspecialchars($templateHeading) ?>;
        --certificate-font: <?= htmlspecialchars($templateFontFamily) ?>;
    "
>
    <!-- Existing original logo -->
    <img
        src="/ims/public/assets/logo.png"
        alt="CENTEXS Logo"
        class="certificate-logo"
    >

    <!-- New watermark asset -->
    <img
        src="/ims/public/assets/certificate-watermark.png"
        alt=""
        aria-hidden="true"
        class="certificate-watermark"
    >

    <div class="certificate-title">
        <div class="certificate-title-main">CERTIFICATE</div>
        <div class="certificate-title-sub">OF COMPLETION</div>
    </div>

    <div class="certificate-intro">This is to certify that</div>

    <div class="certificate-participant-name">
        <?= htmlspecialchars($participantName) ?>
    </div>

    <div class="certificate-completion-text">
        has successfully completed the training<br>
        programme for :
    </div>

    <div class="certificate-course-block">
        <div class="certificate-course-title">
            <?= htmlspecialchars($courseTitle) ?>
        </div>

        <?php if ($courseDate !== ''): ?>
            <div class="certificate-course-date">
                (<?= htmlspecialchars($courseDate) ?>)
            </div>
        <?php endif; ?>
    </div>

    <div class="certificate-congratulation">
        <?= nl2br(htmlspecialchars($congratulationText)) ?>
    </div>

    <!-- New signature asset -->
    <img
        src="/ims/public/assets/signature.jpg"
        alt="Chief Executive Officer Signature"
        class="certificate-signature"
    >

    <div class="certificate-signature-line" aria-hidden="true"></div>

    <div class="certificate-signatory-name">
        Dato Haji Syeed Mohd Hussien<br>
        Bin Wan Abd Rahman
    </div>

    <div class="certificate-signatory-title">
        Chief Executive Officer<br>
        Centre for Technology Excellence<br>
        Sarawak
    </div>
</div>

<?php else: ?>

<!-- ====================================================
     ALL CERTIFICATES LIST
     ==================================================== -->
<?php if (empty($allCerts)): ?>
<div class="card">
    <div class="empty-state">
        <i class="fa fa-certificate"></i>
        <h3>No certificates yet</h3>
        <p>Complete a course and pass the assessment to earn your certificate.</p>
        <a href="/ims/portal/register_course.php" class="btn btn-primary" style="margin-top:14px">
            <i class="fa fa-file-signature"></i> Register for a Course
        </a>
    </div>
</div>
<?php else: ?>
<div class="certificate-course-grid">
<?php foreach ($allCerts as $c): ?>
<div class="card certificate-course-card">
    <div class="certificate-course-card-body">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:14px">
            <div style="width:48px;height:48px;background:var(--orange-dim);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="fa fa-certificate" style="font-size:22px;color:var(--orange)"></i>
            </div>
            <span class="badge badge-green"><i class="fa fa-circle-check"></i> Issued</span>
        </div>

        <div class="fw-600 certificate-course-title">
            <?= htmlspecialchars($c['title']) ?>
        </div>
        <div class="fs-12 text-muted mb-16" style="margin-bottom:12px">
            <?= htmlspecialchars($c['code']) ?>
        </div>

        <div class="certificate-course-meta">
            <div>
                <span class="text-muted">Cert No:</span><br>
                <span class="fw-600"><?= htmlspecialchars($c['cert_no']) ?></span>
            </div>
            <div>
                <span class="text-muted">Date:</span><br>
                <span class="fw-600"><?= htmlspecialchars(certificateDisplayDate($c['intake_date'] ?? '')) ?></span>
            </div>
        </div>

        <a href="/ims/portal/certificate.php?reg_id=<?= $c['reg_id'] ?>" class="btn btn-primary certificate-course-button">
            <i class="fa fa-eye"></i> View & Print
        </a>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
</div><!-- .reveal-y -->

<style>
@import url('https://fonts.googleapis.com/css2?family=Allura&display=swap');

/* ============================================================
   CERTIFICATE COURSE CARDS
   Stable four-column desktop view with equal-height frames.
   ============================================================ */
.portal-section-shell,
.portal-section-panel,
.portal-section-panel > .reveal-y {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.portal-section-panel {
    overflow-x: hidden;
}

.certificate-course-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    align-items: stretch;
    gap: 18px;

    width: 100%;
    max-width: 100%;
    min-width: 0;

    /* Keep every card frame comfortably inside the large panel border. */
    margin: 0;
    padding: 18px 20px 24px;
    box-sizing: border-box;
}

.certificate-course-card {
    display: flex;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    height: 100%;
    margin: 0;
    overflow: hidden;
    box-sizing: border-box;
    background: var(--surface);

    border: 1px solid var(--border) !important;
    border-left: 4px solid var(--orange) !important;
    border-radius: 15px !important;
    box-shadow: 0 3px 12px rgba(20, 31, 61, 0.07);
}

.certificate-course-card-body {
    display: flex;
    flex-direction: column;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    min-height: 320px;
    padding: 24px;
    box-sizing: border-box;
}

.certificate-course-title {
    min-width: 0;
    min-height: 48px;
    margin-bottom: 4px;
    color: var(--navy);
    font-size: 15px;
    line-height: 1.4;
    overflow-wrap: anywhere;
    word-break: normal;
}

.certificate-course-meta {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 10px 16px;
    min-width: 0;
    margin-top: 6px;
    margin-bottom: 16px;
    font-size: 12px;
}

.certificate-course-meta > div,
.certificate-course-meta span {
    min-width: 0;
    max-width: 100%;
    overflow-wrap: anywhere;
}

.certificate-course-button {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    margin-top: auto;
    justify-content: center;
    box-sizing: border-box;
}

/* Standard laptop sizes */
@media (max-width: 1450px) {
    .certificate-course-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        padding: 16px 18px 22px;
    }
}

@media (max-width: 1080px) {
    .certificate-course-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        padding: 14px 16px 20px;
    }
}

@media (max-width: 720px) {
    .certificate-course-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 14px;
        padding: 12px 12px 18px;
    }

    .certificate-course-card-body {
        min-height: 0;
        padding: 18px;
    }

    .certificate-course-title {
        min-height: 0;
    }
}

@media (max-width: 420px) {
    .certificate-course-meta {
        grid-template-columns: minmax(0, 1fr);
        gap: 10px;
    }
}


.certificate-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
}

/* ============================================================
   OFFICIAL CERTIFICATE — A4 PORTRAIT
   ============================================================ */
.official-certificate {
    position: relative;
    width: 210mm;
    height: 297mm;
    max-width: 100%;
    margin: 0 auto;
    overflow: hidden;
    background: var(--certificate-background, #ffffff);
    color: var(--certificate-heading, #000000);
    font-family: var(--certificate-font, Arial, Helvetica, sans-serif);
    box-sizing: border-box;
    box-shadow:
        inset 0 0 0 2px var(--certificate-accent, #F0F0F0),
        0 8px 40px rgba(0, 0, 0, 0.14);
    print-color-adjust: exact;
    -webkit-print-color-adjust: exact;
}

.certificate-title,
.certificate-title-main,
.certificate-title-sub,
.certificate-intro,
.certificate-participant-name,
.certificate-completion-text,
.certificate-course-block,
.certificate-course-title,
.certificate-course-date,
.certificate-congratulation,
.certificate-signatory-name,
.certificate-signatory-title {
    color: var(--certificate-heading, #000000);
}

.certificate-logo {
    position: absolute;
    z-index: 3;
    top: 6mm;
    left: 50%;
    width: 39mm;
    height: auto;
    transform: translateX(-50%);
    object-fit: contain;
}

.certificate-watermark {
    position: absolute;
    z-index: 1;
    top: 47%;
    left: 50%;
    width: 166mm;
    height: auto;
    transform: translate(-50%, -50%);
    object-fit: contain;
    pointer-events: none;
}

.certificate-title,
.certificate-intro,
.certificate-participant-name,
.certificate-completion-text,
.certificate-course-block,
.certificate-congratulation,
.certificate-signatory-name,
.certificate-signatory-title {
    position: absolute;
    z-index: 3;
    left: 50%;
    transform: translateX(-50%);
    width: 90%;
    text-align: center;
    box-sizing: border-box;
}

.certificate-title {
    top: 43mm;
    font-weight: 900;
    text-transform: uppercase;
}

.certificate-title-main {
    font-size: 15mm;
    line-height: 0.88;
    letter-spacing: -0.7mm;
}

.certificate-title-sub {
    margin-top: 1.8mm;
    font-size: 8.3mm;
    line-height: 1;
    letter-spacing: -0.25mm;
}

.certificate-intro {
    top: 80mm;
    font-size: 4.6mm;
    line-height: 1.2;
    font-weight: 800;
}

.certificate-participant-name {
    top: 97mm;
    padding: 0 8mm;
    font-size: 6.1mm;
    line-height: 1.1;
    font-weight: 900;
    text-transform: uppercase;
    overflow-wrap: anywhere;
}

.certificate-completion-text {
    top: 112mm;
    font-family: "Allura", "Segoe Script", "Brush Script MT", cursive;
    font-size: 8mm;
    line-height: 0.72;
    font-weight: 400;
    letter-spacing: 0;
}

.certificate-course-block {
    top: 143mm;
    padding: 0 7mm;
    text-transform: uppercase;
}

.certificate-course-title {
    font-size: 5.9mm;
    line-height: 1.08;
    font-weight: 900;
    overflow-wrap: anywhere;
}

.certificate-course-date {
    margin-top: 1.2mm;
    font-size: 4.7mm;
    line-height: 1.05;
    font-weight: 900;
    text-transform: uppercase;
}

.certificate-congratulation {
    top: 169mm;
    width: 82%;
    font-size: 3.75mm;
    line-height: 1.25;
    font-weight: 400;
    white-space: normal;
}

.certificate-signature {
    position: absolute;
    z-index: 3;
    top: 204.5mm;
    left: 50%;
    width: 84mm;
    max-height: 35mm;
    transform: translateX(-50%);
    object-fit: contain;
    mix-blend-mode: multiply;
}

.certificate-signature-line {
    position: absolute;
    z-index: 3;
    top: 239mm;
    left: 50%;
    width: 84mm;
    border-top: 0.55mm solid #000000;
    transform: translateX(-50%);
}

.certificate-signatory-name {
    top: 243mm;
    font-size: 4.25mm;
    line-height: 1.12;
    font-weight: 900;
}

.certificate-signatory-title {
    top: 259mm;
    font-size: 3.4mm;
    line-height: 1.25;
    font-weight: 400;
}

@media (max-width: 900px) {
    .official-certificate {
        width: 100%;
        height: auto;
        aspect-ratio: 210 / 297;
    }
}

@media print {
    html,
    body {
        width: 210mm !important;
        height: 297mm !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
    }

    .sidebar,
    .topbar,
    .no-print,
    .page-header,
    .breadcrumb {
        display: none !important;
    }

    .main,
    .page-content,
    .portal-section-shell,
    .portal-section-panel,
    .reveal-y {
        width: 210mm !important;
        height: 297mm !important;
        max-width: none !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    #certificate {
        width: 210mm !important;
        height: 297mm !important;
        max-width: none !important;
        margin: 0 !important;
        box-shadow: none !important;
        page-break-before: avoid;
        page-break-after: avoid;
        page-break-inside: avoid;
    }

    @page {
        size: A4 portrait;
        margin: 0;
    }
}
</style>

</div><!-- .portal-section-panel -->
</div><!-- .portal-section-shell -->

<?php require_once IMS_ROOT . '/includes/footer.php'; ?>