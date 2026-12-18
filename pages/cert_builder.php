<?php
// ============================================================
// IMS v2 — Certificate Builder (Admin)  |  pages/cert_builder.php
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'Certificate Builder';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';
require_once IMS_ROOT . '/includes/mailer.php';
$db = getDB();

$defaultCongratulationText = "Congratulations on your active participation in this programme,
which has equipped you with valuable knowledge and practical skills
relevant to the course content, learning outcomes, and industry applications.";

function certificateTemplateHex(?string $value, string $fallback): string
{
    $value = strtoupper(trim((string)$value));
    return preg_match('/^#[0-9A-F]{6}$/', $value) ? $value : $fallback;
}

// Load the current template.
$tpl = $db->query("SELECT * FROM cert_templates ORDER BY id DESC LIMIT 1")->fetch();

// Safety fallback in case the database does not yet contain a template row.
if (!$tpl) {
    $db->prepare("
        INSERT INTO cert_templates (
            name, bg_color, border_color, header_color,
            title_text, body_text, footer_text,
            show_logo, show_signature, sig_name, font_style
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        'CENTEXS Official',
        '#FFFFFF',
        '#000000',
        '#000000',
        'CERTIFICATE OF COMPLETION',
        'This is to certify that',
        $defaultCongratulationText,
        1,
        1,
        'Dato Haji Syeed Mohd Hussien Bin Wan Abd Rahman',
        'sans-serif',
    ]);

    $tpl = $db->query("SELECT * FROM cert_templates ORDER BY id DESC LIMIT 1")->fetch();
}

// Save the template identity, colours, font style, and certificate text.
// Participant name, course title, and date remain preview-only here;
// the issued certificate receives those values from the database.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_template') {
    csrfValidate();

    $templateName = trim((string)($_POST['name'] ?? 'CENTEXS Official'));
    if ($templateName === '') {
        $templateName = 'CENTEXS Official';
    }

    $fontStyle = ($_POST['font_style'] ?? 'sans-serif') === 'serif'
        ? 'serif'
        : 'sans-serif';

    $backgroundColor = certificateTemplateHex(
        $_POST['bg_color'] ?? '#FFFFFF',
        '#FFFFFF'
    );
    $borderColor = certificateTemplateHex(
        $_POST['border_color'] ?? '#F0F0F0',
        '#F0F0F0'
    );
    $headingColor = certificateTemplateHex(
        $_POST['header_color'] ?? '#000000',
        '#000000'
    );

    $congratulationText = trim((string)($_POST['footer_text'] ?? ''));
    if ($congratulationText === '') {
        $congratulationText = $defaultCongratulationText;
    }

    $db->prepare("
        UPDATE cert_templates
        SET name = :name,
            bg_color = :bg,
            border_color = :border,
            header_color = :header,
            font_style = :font,
            footer_text = :footer,
            updated_at = datetime('now','localtime')
        WHERE id = :id
    ")->execute([
        ':name'   => $templateName,
        ':bg'     => $backgroundColor,
        ':border' => $borderColor,
        ':header' => $headingColor,
        ':font'   => $fontStyle,
        ':footer' => $congratulationText,
        ':id'     => $tpl['id'],
    ]);

    $_SESSION['flash'] = [
        'type' => 'success',
        'msg'  => 'Certificate template saved successfully.',
    ];

    logActivity(
        'UPDATE_CERT_TEMPLATE',
        'cert_templates',
        $tpl['id'],
        'Updated official certificate template settings'
    );

    header('Location: cert_builder.php');
    exit;
}

// Action: issue a certificate to a specific enrolment.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'issue_cert') {
    csrfValidate();
    $enrolId = (int)($_POST['enrol_id'] ?? 0);

    if ($enrolId > 0) {
        $year = date('Y');
        $last = $db->query("SELECT cert_no FROM enrolments WHERE cert_no LIKE 'CERT-$year-%' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $seq  = $last ? (int)substr($last, -3) + 1 : 1;
        $certNo = "CERT-$year-" . str_pad($seq, 3, '0', STR_PAD_LEFT);

        $db->prepare("
            UPDATE enrolments
            SET cert_issued = 1,
                cert_no = ?
            WHERE id = ?
              AND result = 'Pass'
        ")->execute([$certNo, $enrolId]);

        // Send certificate-ready email.
        $info = $db->prepare("
            SELECT p.full_name,
                   p.email,
                   c.title,
                   c.code
            FROM enrolments e
            JOIN registrations r ON r.id = e.registration_id
            JOIN participants p ON p.id = r.participant_id
            JOIN courses c ON c.id = r.course_id
            WHERE e.id = ?
        ");
        $info->execute([$enrolId]);
        $info = $info->fetch();

        if ($info && $info['email']) {
            mailCertificateReady(
                [
                    'full_name' => $info['full_name'],
                    'email'     => $info['email'],
                ],
                [
                    'title' => $info['title'],
                    'code'  => $info['code'],
                ],
                $certNo
            );
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'msg'  => "Certificate $certNo issued and email sent to participant.",
        ];
    }

    header('Location: cert_builder.php');
    exit;
}

require_once IMS_ROOT . '/includes/header.php';

// Reload the latest saved template after POST handling.
$tpl = $db->query("SELECT * FROM cert_templates ORDER BY id DESC LIMIT 1")->fetch();

$congratulationText = trim((string)($tpl['footer_text'] ?? ''));
$normalizedCongratulationText = preg_replace('/\s+/', ' ', $congratulationText) ?? '';

// Detect values saved by the previous certificate interface, including
// truncated text such as "...which have equip".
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

    // One-time migration: save the new default into the current template row
    // so the textarea and participant certificate use the same full wording.
    $db->prepare("
        UPDATE cert_templates
        SET footer_text = :footer,
            updated_at = datetime('now','localtime')
        WHERE id = :id
    ")->execute([
        ':footer' => $defaultCongratulationText,
        ':id'     => $tpl['id'],
    ]);

    $tpl['footer_text'] = $defaultCongratulationText;
}

$templateName = trim((string)($tpl['name'] ?? 'CENTEXS Official'));
if ($templateName === '') {
    $templateName = 'CENTEXS Official';
}

$templateFont = (($tpl['font_style'] ?? 'sans-serif') === 'serif')
    ? 'serif'
    : 'sans-serif';

$templateBackground = certificateTemplateHex(
    $tpl['bg_color'] ?? '#FFFFFF',
    '#FFFFFF'
);
$templateBorder = certificateTemplateHex(
    $tpl['border_color'] ?? '#F0F0F0',
    '#F0F0F0'
);

// Migrate previous default/test accent colours to the official black accent.
// Other colours selected later by the admin remain editable.
$legacyTemplateBorders = ['#E85D04', '#FFFFFF', '#702433', '#000000'];
if (in_array($templateBorder, $legacyTemplateBorders, true)) {
    $templateBorder = '#F0F0F0';

    if (!empty($tpl['id'])) {
        $db->prepare("
            UPDATE cert_templates
            SET border_color = :border
            WHERE id = :id
        ")->execute([
            ':border' => $templateBorder,
            ':id'     => $tpl['id'],
        ]);

        $tpl['border_color'] = $templateBorder;
    }
}
$templateHeading = certificateTemplateHex(
    $tpl['header_color'] ?? '#000000',
    '#000000'
);

// Migrate the previous navy default to the official black heading colour.
if ($templateHeading === '#1A1F3C') {
    $templateHeading = '#000000';

    if (!empty($tpl['id'])) {
        $db->prepare("
            UPDATE cert_templates
            SET header_color = :header
            WHERE id = :id
        ")->execute([
            ':header' => $templateHeading,
            ':id'     => $tpl['id'],
        ]);

        $tpl['header_color'] = $templateHeading;
    }
}

// Ready-to-issue enrolments: passed and no certificate yet.
$readyList = $db->query("
    SELECT e.id AS enrol_id,
           e.score,
           e.attendance_pct,
           p.full_name,
           c.title AS course_title,
           c.code,
           r.intake_date,
           r.reg_no
    FROM enrolments e
    JOIN registrations r ON r.id = e.registration_id
    JOIN participants p ON p.id = r.participant_id
    JOIN courses c ON c.id = r.course_id
    WHERE e.result = 'Pass'
      AND e.cert_issued = 0
    ORDER BY r.intake_date DESC
")->fetchAll();

// Recently issued certificates.
$recentCerts = $db->query("
    SELECT e.cert_no,
           e.cert_issued,
           p.full_name,
           c.code,
           r.intake_date
    FROM enrolments e
    JOIN registrations r ON r.id = e.registration_id
    JOIN participants p ON p.id = r.participant_id
    JOIN courses c ON c.id = r.course_id
    WHERE e.cert_issued = 1
    ORDER BY e.enrolled_at DESC
    LIMIT 8
")->fetchAll();
?>

<div class="admin-section-shell certificate-builder-shell"><div class="admin-section-panel certificate-builder-panel">

<div class="breadcrumb reveal-y">
    <a href="/ims/index.php">Dashboard</a>
    <span class="sep">›</span>
    Certificate Builder
</div>

<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>Certificate Builder</h1>
        <p>Preview the official certificate and issue certificates to participants</p>
    </div>
    <a href="/ims/portal/certificate.php" target="_blank" class="btn btn-secondary">
        <i class="fa fa-eye"></i> Preview as Participant
    </a>
</div>

<div class="certificate-builder-grid reveal-y delay-2">

    <!-- LEFT: Official certificate editor and preview -->
    <div class="certificate-builder-column">
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa fa-pen-to-square"></i> Certificate Content</div>
                <span class="fs-12 text-muted">
                    Last updated:
                    <?= isset($tpl['updated_at']) ? date('d M Y H:i', strtotime($tpl['updated_at'])) : 'Never' ?>
                </span>
            </div>

            <div class="card-body">
                <form method="POST" id="tplForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save_template">

                    <div class="form-section-title">Template Settings</div>

                    <div class="form-grid form-grid-2" style="margin-bottom:16px">
                        <div class="form-group">
                            <label>Template Name</label>
                            <input
                                type="text"
                                name="name"
                                id="template_name"
                                class="form-control"
                                value="<?= htmlspecialchars($templateName) ?>"
                                maxlength="100"
                            >
                        </div>

                        <div class="form-group">
                            <label>Font Style</label>
                            <select name="font_style" id="font_style" class="form-control">
                                <option value="serif" <?= $templateFont === 'serif' ? 'selected' : '' ?>>
                                    Serif (Classic / Formal)
                                </option>
                                <option value="sans-serif" <?= $templateFont === 'sans-serif' ? 'selected' : '' ?>>
                                    Sans-serif (Modern)
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="form-section-title">Colours</div>

                    <div class="form-grid form-grid-3" style="margin-bottom:18px">
                        <div class="form-group">
                            <label>Background</label>
                            <div class="certificate-color-control">
                                <input
                                    type="color"
                                    name="bg_color"
                                    id="bg_color"
                                    value="<?= htmlspecialchars($templateBackground) ?>"
                                    class="certificate-color-picker"
                                >
                                <input
                                    type="text"
                                    id="bgHex"
                                    class="form-control certificate-color-text"
                                    value="<?= htmlspecialchars($templateBackground) ?>"
                                    maxlength="7"
                                    spellcheck="false"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Border / Accent</label>
                            <div class="certificate-color-control">
                                <input
                                    type="color"
                                    name="border_color"
                                    id="border_color"
                                    value="<?= htmlspecialchars($templateBorder) ?>"
                                    class="certificate-color-picker"
                                >
                                <input
                                    type="text"
                                    id="borderHex"
                                    class="form-control certificate-color-text"
                                    value="<?= htmlspecialchars($templateBorder) ?>"
                                    maxlength="7"
                                    spellcheck="false"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Text Colour</label>
                            <div class="certificate-color-control">
                                <input
                                    type="color"
                                    name="header_color"
                                    id="header_color"
                                    value="<?= htmlspecialchars($templateHeading) ?>"
                                    class="certificate-color-picker"
                                >
                                <input
                                    type="text"
                                    id="headerHex"
                                    class="form-control certificate-color-text"
                                    value="<?= htmlspecialchars($templateHeading) ?>"
                                    maxlength="7"
                                    spellcheck="false"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="form-section-title">Preview Information</div>
                    <p class="form-hint" style="margin-bottom:14px">
                        Participant name, course title and course date below are for the live preview only.
                        The issued certificate uses the participant and course data saved in the system.
                    </p>

                    <div class="form-grid" style="margin-bottom:16px">
                        <div class="form-group">
                            <label>Participant Full Name</label>
                            <input
                                type="text"
                                id="preview_name"
                                class="form-control"
                                value="NORAIDAH BINTI MOHAMAD"
                                maxlength="120"
                            >
                        </div>

                        <div class="form-group">
                            <label>Course Title</label>
                            <input
                                type="text"
                                id="preview_course"
                                class="form-control"
                                value="CELIK AI : MEMACU PENDIDIKAN"
                                maxlength="160"
                            >
                        </div>

                        <div class="form-group">
                            <label>Course Date</label>
                            <input
                                type="text"
                                id="preview_date"
                                class="form-control"
                                value="22 NOVEMBER 2025"
                                maxlength="80"
                            >
                        </div>
                    </div>

                    <div class="form-section-title">Body Intro Line</div>
                    <div class="form-group" style="margin-bottom:16px">
                        <label>Text</label>
                        <textarea
                            name="footer_text"
                            id="footer_text"
                            class="form-control"
                            rows="5"
                            maxlength="600"
                        ><?= htmlspecialchars($congratulationText) ?></textarea>
                        <span class="form-hint">
                            This formal message is saved and appears on all official certificates.
                        </span>
                    </div>

                    <div style="display:flex;gap:10px;flex-wrap:wrap">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Save Template
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetPreview()">
                            <i class="fa fa-rotate-left"></i> Reset Preview
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Live Preview -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa fa-eye"></i> Live Preview</div>
                <span class="fs-12 text-muted">Updates as you type</span>
            </div>

            <div class="card-body certificate-preview-wrap">
                <div
                    id="certPreview"
                    class="official-certificate-preview"
                    style="
                        --preview-background: <?= htmlspecialchars($templateBackground) ?>;
                        --preview-accent: <?= htmlspecialchars($templateBorder) ?>;
                        --preview-heading: <?= htmlspecialchars($templateHeading) ?>;
                        --preview-font: <?= $templateFont === 'serif'
                            ? "'Times New Roman', Georgia, serif"
                            : "Arial, Helvetica, sans-serif" ?>;
                    "
                >
                    <img
                        src="/ims/public/assets/logo.png"
                        alt="CENTEXS Logo"
                        class="preview-logo"
                    >

                    <img
                        src="/ims/public/assets/certificate-watermark.png"
                        alt=""
                        aria-hidden="true"
                        class="preview-watermark"
                    >

                    <div class="preview-title">
                        <div class="preview-title-main">CERTIFICATE</div>
                        <div class="preview-title-sub">OF COMPLETION</div>
                    </div>

                    <div class="preview-intro">This is to certify that</div>

                    <div id="pv-name" class="preview-name">
                        NORAIDAH BINTI MOHAMAD
                    </div>

                    <div class="preview-completion">
                        has successfully completed the training<br>
                        programme for :
                    </div>

                    <div class="preview-course-block">
                        <div id="pv-course" class="preview-course-title">
                            CELIK AI : MEMACU PENDIDIKAN
                        </div>
                        <div id="pv-date" class="preview-course-date">
                            (22 NOVEMBER 2025)
                        </div>
                    </div>

                    <div id="pv-congratulation" class="preview-congratulation">
                        <?= nl2br(htmlspecialchars($congratulationText)) ?>
                    </div>

                    <img
                        src="/ims/public/assets/signature.jpg"
                        alt="Chief Executive Officer Signature"
                        class="preview-signature"
                    >

                    <div class="preview-signature-line" aria-hidden="true"></div>

                    <div class="preview-signatory-name">
                        Dato Haji Syeed Mohd Hussien<br>
                        Bin Wan Abd Rahman
                    </div>

                    <div class="preview-signatory-title">
                        Chief Executive Officer<br>
                        Centre for Technology Excellence<br>
                        Sarawak
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: Issue certificates and recent certificates -->
    <div class="certificate-builder-column">

        <!-- Ready to issue -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa fa-certificate"></i> Ready to Issue</div>
                <span class="badge badge-orange"><?= count($readyList) ?> pending</span>
            </div>

            <?php if (empty($readyList)): ?>
            <div class="empty-state" style="padding:30px 20px">
                <i class="fa fa-circle-check" style="font-size:32px;color:var(--green)"></i>
                <p style="margin-top:8px;font-size:13px;color:var(--text-muted)">
                    All passed participants have been issued certificates.
                </p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Participant</th>
                            <th>Course</th>
                            <th>Score</th>
                            <th style="text-align:center">Issue</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($readyList as $i => $row): ?>
                    <tr>
                        <td class="col-num"><?= $i + 1 ?></td>
                        <td>
                            <div class="fw-600"><?= htmlspecialchars($row['full_name']) ?></div>
                            <div class="fs-12 text-muted"><?= date('d M Y', strtotime($row['intake_date'])) ?></div>
                        </td>
                        <td>
                            <div class="fw-600"><?= htmlspecialchars($row['code']) ?></div>
                            <div class="fs-12 text-muted truncate" style="max-width:130px">
                                <?= htmlspecialchars($row['course_title']) ?>
                            </div>
                        </td>
                        <td>
                            <div class="fw-600"><?= $row['score'] ?></div>
                            <div class="fs-12 text-muted"><?= $row['attendance_pct'] ?>% att.</div>
                        </td>
                        <td style="text-align:center">
                            <form
                                method="POST"
                                style="display:inline"
                                onsubmit="return confirm('Issue certificate to <?= htmlspecialchars(addslashes($row['full_name'])) ?>? An email will be sent.')"
                            >
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="issue_cert">
                                <input type="hidden" name="enrol_id" value="<?= $row['enrol_id'] ?>">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fa fa-certificate"></i> Issue
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recently issued -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa fa-clock-rotate-left"></i> Recently Issued</div>
                <a href="/ims/pages/enrolments.php?cert=1" class="btn btn-secondary btn-sm">View All</a>
            </div>

            <?php if (empty($recentCerts)): ?>
            <div style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px">
                No certificates issued yet.
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Cert No.</th>
                            <th>Participant</th>
                            <th>Course</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentCerts as $rc): ?>
                    <tr>
                        <td class="fw-600 text-orange fs-12">
                            <?= htmlspecialchars($rc['cert_no']) ?>
                        </td>
                        <td>
                            <div class="fw-600"><?= htmlspecialchars($rc['full_name']) ?></div>
                            <div class="fs-12 text-muted"><?= date('d M Y', strtotime($rc['intake_date'])) ?></div>
                        </td>
                        <td class="fw-600 fs-12"><?= htmlspecialchars($rc['code']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- How it works -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa fa-lightbulb"></i> How It Works</div>
            </div>
            <div class="card-body" style="font-size:13px;color:var(--text-muted);line-height:1.8">
                <ol style="padding-left:18px;display:flex;flex-direction:column;gap:6px">
                    <li>Type sample participant, course and date information to check the live preview.</li>
                    <li>Adjust the template name, font, colours and certificate text, then click <strong>Save Template</strong>.</li>
                    <li>Click <strong>Issue</strong> for a passed participant to generate the certificate number and send the email.</li>
                    <li>The actual certificate automatically uses the participant name, course title and course date stored in the system.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Allura&display=swap');

.admin-section-shell,
.admin-section-panel {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
}

/* Keep all Certificate Builder content inside the rounded dashboard frame. */
.certificate-builder-shell {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    overflow-x: hidden;
    box-sizing: border-box;
}

.certificate-builder-panel {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    padding: 0 20px 24px;
    overflow: hidden;
    border-radius: 18px;
    box-sizing: border-box;
}

.certificate-builder-panel > .breadcrumb {
    max-width: 100%;
    margin: 0 0 14px;
    box-sizing: border-box;
    overflow-wrap: anywhere;
}

.certificate-builder-panel > .page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px 18px;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    margin-bottom: 18px;
    box-sizing: border-box;
}

.certificate-builder-panel > .page-header .page-header-left {
    flex: 1 1 360px;
    min-width: 0;
    max-width: 100%;
}

.certificate-builder-panel > .page-header .page-header-left h1,
.certificate-builder-panel > .page-header .page-header-left p {
    max-width: 100%;
    overflow-wrap: anywhere;
}

.certificate-builder-panel > .page-header > .btn {
    flex: 0 1 auto;
    max-width: 100%;
    white-space: normal;
    text-align: center;
    justify-content: center;
    box-sizing: border-box;
}

.certificate-builder-grid .card-header > .fs-12 {
    max-width: 100%;
    margin-left: auto;
    white-space: normal;
    text-align: right;
    overflow-wrap: anywhere;
}

.certificate-builder-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    align-items: start;
    gap: 20px;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.certificate-builder-column {
    display: flex;
    flex-direction: column;
    gap: 16px;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.certificate-builder-grid .card {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    overflow: hidden;
    box-sizing: border-box;
}

.certificate-builder-grid .card-header,
.certificate-builder-grid .card-body,
.certificate-builder-grid form,
.certificate-builder-grid .form-grid,
.certificate-builder-grid .form-group {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.certificate-builder-grid .card-header {
    flex-wrap: wrap;
    gap: 8px;
}

.certificate-builder-grid .form-control {
    display: block;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.certificate-builder-grid textarea.form-control {
    resize: vertical;
    overflow-wrap: anywhere;
}

.certificate-color-control {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    min-width: 0;
}

.certificate-color-picker {
    width: 42px;
    height: 38px;
    flex: 0 0 42px;
    padding: 2px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #ffffff;
    cursor: pointer;
}

.certificate-color-text {
    flex: 1 1 auto;
    min-width: 0;
    font-family: Consolas, "Courier New", monospace;
    text-transform: uppercase;
}

.certificate-builder-grid .form-hint,
.certificate-builder-grid .page-header-left,
.certificate-builder-grid .card-title {
    min-width: 0;
    overflow-wrap: anywhere;
}


.certificate-preview-wrap {
    display: flex;
    justify-content: center;
    padding: 18px !important;
    background: #f5f6f8;
    overflow: auto;
}

.official-certificate-preview {
    position: relative;
    width: min(100%, 430px);
    aspect-ratio: 210 / 297;
    overflow: hidden;
    background: var(--preview-background, #ffffff);
    color: var(--preview-heading, #000000);
    font-family: var(--preview-font, Arial, Helvetica, sans-serif);
    box-shadow:
        inset 0 0 0 2px var(--preview-accent, #F0F0F0),
        0 6px 22px rgba(0, 0, 0, 0.14);
}

.preview-title,
.preview-title-main,
.preview-title-sub,
.preview-intro,
.preview-name,
.preview-completion,
.preview-course-block,
.preview-course-title,
.preview-course-date,
.preview-congratulation,
.preview-signatory-name,
.preview-signatory-title {
    color: var(--preview-heading, #000000);
}

.preview-logo {
    position: absolute;
    z-index: 3;
    top: 2.1%;
    left: 50%;
    width: 18.6%;
    height: auto;
    transform: translateX(-50%);
    object-fit: contain;
}

.preview-watermark {
    position: absolute;
    z-index: 1;
    top: 47%;
    left: 50%;
    width: 79%;
    height: auto;
    transform: translate(-50%, -50%);
    object-fit: contain;
    pointer-events: none;
}

.preview-title,
.preview-intro,
.preview-name,
.preview-completion,
.preview-course-block,
.preview-congratulation,
.preview-signatory-name,
.preview-signatory-title {
    position: absolute;
    z-index: 3;
    left: 50%;
    width: 90%;
    transform: translateX(-50%);
    text-align: center;
    box-sizing: border-box;
}

.preview-title {
    top: 14.5%;
    font-weight: 900;
    text-transform: uppercase;
}

.preview-title-main {
    font-size: 34px;
    line-height: 0.88;
    letter-spacing: -1.6px;
}

.preview-title-sub {
    margin-top: 5px;
    font-size: 19px;
    line-height: 1;
    letter-spacing: -0.5px;
}

.preview-intro {
    top: 27%;
    font-size: 13px;
    font-weight: 800;
}

.preview-name {
    top: 33.2%;
    padding: 0 14px;
    font-size: 16px;
    line-height: 1.1;
    font-weight: 900;
    text-transform: uppercase;
    overflow-wrap: anywhere;
}

.preview-completion {
    top: 38.2%;
    font-family: "Allura", "Segoe Script", "Brush Script MT", cursive;
    font-size: 21px;
    line-height: 0.72;
    font-weight: 400;
    letter-spacing: 0;
}

.preview-course-block {
    top: 48.2%;
    padding: 0 14px;
    text-transform: uppercase;
}

.preview-course-title {
    font-size: 15px;
    line-height: 1.08;
    font-weight: 900;
    overflow-wrap: anywhere;
}

.preview-course-date {
    margin-top: 3px;
    font-size: 12px;
    line-height: 1.05;
    font-weight: 900;
}

.preview-congratulation {
    top: 57%;
    width: 82%;
    font-size: 10px;
    line-height: 1.25;
    white-space: normal;
}

.preview-signature {
    position: absolute;
    z-index: 3;
    top: 68.8%;
    left: 50%;
    width: 40%;
    max-height: 11.8%;
    transform: translateX(-50%);
    object-fit: contain;
    mix-blend-mode: multiply;
}

.preview-signature-line {
    position: absolute;
    z-index: 3;
    top: 80.4%;
    left: 50%;
    width: 40%;
    border-top: 2px solid #000000;
    transform: translateX(-50%);
}

.preview-signatory-name {
    top: 82.1%;
    font-size: 10.5px;
    line-height: 1.13;
    font-weight: 900;
}

.preview-signatory-title {
    top: 87.6%;
    font-size: 8.5px;
    line-height: 1.25;
}

@media (max-width: 1100px) {
    .certificate-builder-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .preview-title-main { font-size: 29px; }
    .preview-title-sub { font-size: 16px; }
    .preview-name { font-size: 14px; }
    .preview-completion { font-size: 18px; }
    .preview-course-title { font-size: 13px; }
    .preview-congratulation { font-size: 9px; }
}

@media (max-width: 700px) {
    .certificate-builder-panel {
        padding: 0 12px 18px;
        border-radius: 14px;
    }

    .certificate-builder-panel > .page-header {
        display: flex;
        align-items: stretch;
        flex-direction: column;
        gap: 12px;
    }

    .certificate-builder-panel > .page-header > .btn {
        width: 100%;
    }

    .certificate-builder-grid {
        gap: 14px;
    }

    .certificate-builder-column {
        gap: 14px;
    }

    .page-header {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
    }

    .page-header > .btn {
        width: 100%;
        justify-content: center;
    }

    .certificate-builder-grid .card-header {
        padding-left: 14px !important;
        padding-right: 14px !important;
    }

    .certificate-builder-grid .card-body {
        padding-left: 14px !important;
        padding-right: 14px !important;
    }

    .certificate-preview-wrap {
        padding: 10px !important;
    }

    #tplForm > div[style*="display:flex"] {
        width: 100%;
    }

    #tplForm > div[style*="display:flex"] .btn {
        flex: 1 1 150px;
        justify-content: center;
    }
}
</style>

<script>
const previewDefaults = {
    name: 'NORAIDAH BINTI MOHAMAD',
    course: 'CELIK AI : MEMACU PENDIDIKAN',
    date: '22 NOVEMBER 2025',
    congratulation: <?= json_encode($defaultCongratulationText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    templateName: 'CENTEXS Official',
    fontStyle: 'sans-serif',
    background: '#FFFFFF',
    accent: '#F0F0F0',
    heading: '#000000'
};

function normaliseHex(value, fallback) {
    const hex = String(value || '').trim().toUpperCase();
    return /^#[0-9A-F]{6}$/.test(hex) ? hex : fallback;
}

function previewFontFamily(fontStyle) {
    return fontStyle === 'serif'
        ? "'Times New Roman', Georgia, serif"
        : "Arial, Helvetica, sans-serif";
}

function syncPickerFromHex(pickerId, textId, fallback) {
    const picker = document.getElementById(pickerId);
    const textInput = document.getElementById(textId);
    const validHex = normaliseHex(textInput.value, '');

    if (validHex !== '') {
        picker.value = validHex;
        textInput.value = validHex;
    } else if (textInput.value.length >= 7) {
        textInput.value = fallback;
        picker.value = fallback;
    }

    updatePreview();
}

function syncHexFromPicker(pickerId, textId) {
    const picker = document.getElementById(pickerId);
    const textInput = document.getElementById(textId);
    textInput.value = picker.value.toUpperCase();
    updatePreview();
}

function updatePreview() {
    const nameInput = document.getElementById('preview_name');
    const courseInput = document.getElementById('preview_course');
    const dateInput = document.getElementById('preview_date');
    const congratulationInput = document.getElementById('footer_text');

    const participantName = (nameInput.value.trim() || previewDefaults.name).toLocaleUpperCase();
    const courseTitle = (courseInput.value.trim() || previewDefaults.course).toLocaleUpperCase();
    const courseDate = (dateInput.value.trim() || previewDefaults.date).toLocaleUpperCase();
    const congratulationText = congratulationInput.value.trim() || previewDefaults.congratulation;

    const fontStyle = document.getElementById('font_style').value;
    const background = normaliseHex(
        document.getElementById('bgHex').value,
        previewDefaults.background
    );
    const accent = normaliseHex(
        document.getElementById('borderHex').value,
        previewDefaults.accent
    );
    const heading = normaliseHex(
        document.getElementById('headerHex').value,
        previewDefaults.heading
    );

    document.getElementById('pv-name').textContent = participantName;
    document.getElementById('pv-course').textContent = courseTitle;
    document.getElementById('pv-date').textContent = `(${courseDate})`;
    document.getElementById('pv-congratulation').textContent = congratulationText;

    const preview = document.getElementById('certPreview');
    preview.style.setProperty('--preview-background', background);
    preview.style.setProperty('--preview-accent', accent);
    preview.style.setProperty('--preview-heading', textColor);
    preview.style.setProperty('--preview-font', previewFontFamily(fontStyle));
}

function resetPreview() {
    document.getElementById('template_name').value = previewDefaults.templateName;
    document.getElementById('font_style').value = previewDefaults.fontStyle;

    document.getElementById('bg_color').value = previewDefaults.background;
    document.getElementById('bgHex').value = previewDefaults.background;

    document.getElementById('border_color').value = previewDefaults.accent;
    document.getElementById('borderHex').value = previewDefaults.accent;

    document.getElementById('header_color').value = previewDefaults.heading;
    document.getElementById('headerHex').value = previewDefaults.heading;

    document.getElementById('preview_name').value = previewDefaults.name;
    document.getElementById('preview_course').value = previewDefaults.course;
    document.getElementById('preview_date').value = previewDefaults.date;
    document.getElementById('footer_text').value = previewDefaults.congratulation;

    updatePreview();
}

['preview_name', 'preview_course', 'preview_date', 'footer_text', 'font_style'].forEach(id => {
    document.getElementById(id).addEventListener('input', updatePreview);
    document.getElementById(id).addEventListener('change', updatePreview);
});

[
    ['bg_color', 'bgHex', previewDefaults.background],
    ['border_color', 'borderHex', previewDefaults.accent],
    ['header_color', 'headerHex', previewDefaults.heading]
].forEach(([pickerId, textId, fallback]) => {
    document.getElementById(pickerId).addEventListener('input', () => {
        syncHexFromPicker(pickerId, textId);
    });

    document.getElementById(textId).addEventListener('input', () => {
        syncPickerFromHex(pickerId, textId, fallback);
    });

    document.getElementById(textId).addEventListener('blur', () => {
        const textInput = document.getElementById(textId);
        const picker = document.getElementById(pickerId);
        const validHex = normaliseHex(textInput.value, picker.value.toUpperCase());

        textInput.value = validHex;
        picker.value = validHex;
        updatePreview();
    });
});

updatePreview();
</script>

</div></div>
<?php require_once IMS_ROOT . '/includes/footer.php'; ?>