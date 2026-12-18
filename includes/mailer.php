<?php
// ============================================================
// IMS v2 — Mailer  |  includes/mailer.php
// Uses PHP mail() — works on XAMPP with Mercury Mail or
// Mailtrap SMTP configured in php.ini
// ============================================================

function sendMail(string $to, string $toName, string $subject, string $bodyHtml): bool {
    $to = filter_var($to, FILTER_SANITIZE_EMAIL);
    $subject = str_replace(["\r", "\n"], '', $subject);
    $from     = 'noreply@centexs.gov.my';
    $fromName = 'CENTEXS ITOP System';

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: $fromName <$from>\r\n";
    $headers .= "Reply-To: $from\r\n";

    $result = @mail($to, $subject, $bodyHtml, $headers);

    // Log to DB regardless of mail success (useful on localhost)
    try {
        $db = getDB();
        $pid = $db->prepare("SELECT id FROM participants WHERE email=? LIMIT 1");
        $pid->execute([$to]);
        $pid = $pid->fetchColumn();
        if ($pid) {
            $db->prepare("INSERT INTO notifications (participant_id,subject,body,status) VALUES (?,?,?,?)")
               ->execute([$pid, $subject, $bodyHtml, $result ? 'sent' : 'failed']);
        }
    } catch (Exception $e) {}

    return $result;
}

function mailRegistrationConfirmed(array $participant, array $course, array $reg): void {
    $body = emailTemplate(
        "Registration Confirmed",
        $participant['full_name'],
        "Your registration for <strong>" . htmlspecialchars($course['title']) . "</strong> has been confirmed.",
        [
            "Registration No." => $reg['reg_no'],
            "Course Code"      => $course['code'],
            "Intake Date"      => date('d M Y', strtotime($reg['intake_date'])),
            "Status"           => "Confirmed ✓",
        ],
        "Please arrive 15 minutes before the session. Bring your IC and a copy of this email."
    );
    sendMail($participant['email'], $participant['full_name'], "Registration Confirmed — " . $course['code'], $body);
}

function mailCertificateReady(array $participant, array $course, string $certNo): void {
    $body = emailTemplate(
        "Your Certificate is Ready",
        $participant['full_name'],
        "Congratulations! Your certificate for <strong>" . htmlspecialchars($course['title']) . "</strong> is now available.",
        [
            "Certificate No." => $certNo,
            "Course"          => $course['title'],
        ],
        'Log in to the IMS Participant Portal to view and print your certificate: <a href="http://localhost/ims/portal/certificate.php" style="color:#E85D04">Click here</a>'
    );
    sendMail($participant['email'], $participant['full_name'], "Certificate Ready — " . $certNo, $body);
}

function mailWelcome(array $participant, string $username, string $tempPass): void {
    $body = emailTemplate(
        "Welcome to CENTEXS ITOP",
        $participant['full_name'],
        "Your participant account has been created. You can now log in to the ITOP Management System.",
        [
            "Username" => $username,
            "Password" => $tempPass,
            "Portal"   => '<a href="http://localhost/ims/login.php" style="color:#E85D04">localhost/ims/login.php</a>',
        ],
        "Please change your password after first login."
    );
    sendMail($participant['email'], $participant['full_name'], "Welcome to CENTEXS ITOP", $body);
}

function emailTemplate(string $title, string $recipientName, string $intro, array $details, string $footer = ''): string {
    $rows = '';
    foreach ($details as $label => $value) {
        $rows .= "<tr><td style='padding:6px 12px;font-weight:600;color:#1A1F3C;white-space:nowrap'>$label</td><td style='padding:6px 12px;color:#374151'>$value</td></tr>";
    }
    return <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#F0F2F8;font-family:Inter,Barlow,sans-serif">
<div style="max-width:560px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.08)">
  <div style="background:#1A1F3C;padding:28px 32px;display:flex;align-items:center;gap:14px">
    <div style="width:42px;height:42px;background:#E85D04;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:18px;flex-shrink:0">C</div>
    <div>
      <div style="color:#fff;font-weight:700;font-size:16px">CENTEXS ITOP</div>
      <div style="color:rgba(255,255,255,.45);font-size:11px;text-transform:uppercase;letter-spacing:.08em">Industry Technology Outreach Programme</div>
    </div>
  </div>
  <div style="padding:28px 32px">
    <h2 style="margin:0 0 6px;font-size:20px;color:#1A1F3C">$title</h2>
    <p style="color:#6B7280;margin:0 0 20px;font-size:14px">Dear $recipientName,</p>
    <p style="color:#374151;font-size:14px;margin:0 0 20px;line-height:1.6">$intro</p>
    <table style="width:100%;border-collapse:collapse;background:#F7F8FC;border-radius:8px;overflow:hidden;font-size:13px;margin-bottom:20px">$rows</table>
    <p style="color:#6B7280;font-size:13px;line-height:1.6">$footer</p>
  </div>
  <div style="background:#F7F8FC;padding:16px 32px;text-align:center;border-top:1px solid #E4E8F0">
    <p style="margin:0;font-size:11px;color:#9CA3AF">CENTEXS — Centre for Technology Excellence Sarawak, Kuching<br>This is an automated message from the ITOP Management System.</p>
  </div>
</div>
</body></html>
HTML;
}
