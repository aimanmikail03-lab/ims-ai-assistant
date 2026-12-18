<?php
require_once __DIR__ . '/security.php';

const REG_STATUSES = ['Registered', 'Confirmed', 'Cancelled'];
const REG_PAYMENT_STATUSES = ['Pending', 'Paid', 'Waived'];

function generateRegNo(PDO $db): string {
    $year = date('Y');
    $last = $db->query("SELECT reg_no FROM registrations WHERE reg_no LIKE 'REG-$year-%' ORDER BY id DESC LIMIT 1")->fetchColumn();
    $seq  = $last ? (int)substr($last, -3) + 1 : 1;
    return "REG-$year-" . str_pad($seq, 3, '0', STR_PAD_LEFT);
}

function findDuplicateRegistration(PDO $db, int $participantId, int $courseId, string $intakeDate, ?int $excludeId = null): ?array {
    $sql = "SELECT id, reg_no, status FROM registrations WHERE participant_id=? AND course_id=? AND intake_date=?";
    $params = [$participantId, $courseId, $intakeDate];
    if ($excludeId !== null) {
        $sql .= " AND id<>?";
        $params[] = $excludeId;
    }
    $sql .= " LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function ensureEnrolmentForRegistration(PDO $db, int $registrationId): bool {
    $stmt = $db->prepare("INSERT OR IGNORE INTO enrolments (registration_id) VALUES (?)");
    $stmt->execute([$registrationId]);
    return $stmt->rowCount() > 0;
}

function createRegistration(PDO $db, array $data): array {
    $pid = (int)($data['participant_id'] ?? 0);
    $cid = (int)($data['course_id'] ?? 0);
    $date = trim((string)($data['intake_date'] ?? ''));
    $status = validateEnum((string)($data['status'] ?? ''), REG_STATUSES, 'Registered');
    $pay = validateEnum((string)($data['payment_status'] ?? ''), REG_PAYMENT_STATUSES, 'Pending');
    $amt = max(0, (float)($data['amount_paid'] ?? 0));
    $notes = trim((string)($data['notes'] ?? ''));

    if ($pid <= 0) return ['ok' => false, 'error' => 'Please select a valid participant.'];
    if ($cid <= 0) return ['ok' => false, 'error' => 'Please select a valid course.'];
    $chk = $db->prepare("SELECT COUNT(*) FROM participants WHERE id=?");
    $chk->execute([$pid]);
    if (!$chk->fetchColumn()) return ['ok' => false, 'error' => 'The selected participant does not exist.'];
    $chk = $db->prepare("SELECT COUNT(*) FROM courses WHERE id=?");
    $chk->execute([$cid]);
    if (!$chk->fetchColumn()) return ['ok' => false, 'error' => 'The selected course does not exist.'];
    if (!validateDate($date)) return ['ok' => false, 'error' => 'Please enter a valid intake date (YYYY-MM-DD).'];

    $dup = findDuplicateRegistration($db, $pid, $cid, $date);
    if ($dup !== null) {
        return ['ok' => false, 'error' => "This participant is already registered for this course on that intake date ({$dup['reg_no']})."];
    }

    $regNo = generateRegNo($db);
    $db->prepare("INSERT INTO registrations (reg_no,participant_id,course_id,intake_date,status,payment_status,amount_paid,notes) VALUES (?,?,?,?,?,?,?,?)")
        ->execute([$regNo, $pid, $cid, $date, $status, $pay, $amt, $notes]);
    $newId = (int)$db->lastInsertId();
    $enrol = false;
    if ($status === 'Confirmed') {
        $enrol = ensureEnrolmentForRegistration($db, $newId);
    }
    return ['ok' => true, 'id' => $newId, 'reg_no' => $regNo, 'status' => $status, 'enrolment_created' => $enrol];
}

function updateRegistration(PDO $db, int $id, array $data): array {
    $pid = (int)($data['participant_id'] ?? 0);
    $cid = (int)($data['course_id'] ?? 0);
    $date = trim((string)($data['intake_date'] ?? ''));
    $status = validateEnum((string)($data['status'] ?? ''), REG_STATUSES, 'Registered');
    $pay = validateEnum((string)($data['payment_status'] ?? ''), REG_PAYMENT_STATUSES, 'Pending');
    $amt = max(0, (float)($data['amount_paid'] ?? 0));
    $notes = trim((string)($data['notes'] ?? ''));

    $chk = $db->prepare("SELECT COUNT(*) FROM registrations WHERE id=?");
    $chk->execute([$id]);
    if (!$chk->fetchColumn()) return ['ok' => false, 'error' => 'Registration not found.'];
    if ($pid <= 0) return ['ok' => false, 'error' => 'Please select a valid participant.'];
    if ($cid <= 0) return ['ok' => false, 'error' => 'Please select a valid course.'];
    $chk = $db->prepare("SELECT COUNT(*) FROM participants WHERE id=?");
    $chk->execute([$pid]);
    if (!$chk->fetchColumn()) return ['ok' => false, 'error' => 'The selected participant does not exist.'];
    $chk = $db->prepare("SELECT COUNT(*) FROM courses WHERE id=?");
    $chk->execute([$cid]);
    if (!$chk->fetchColumn()) return ['ok' => false, 'error' => 'The selected course does not exist.'];
    if (!validateDate($date)) return ['ok' => false, 'error' => 'Please enter a valid intake date (YYYY-MM-DD).'];

    $dup = findDuplicateRegistration($db, $pid, $cid, $date, $id);
    if ($dup !== null) {
        return ['ok' => false, 'error' => "This participant is already registered for this course on that intake date ({$dup['reg_no']})."];
    }

    $db->prepare("UPDATE registrations SET participant_id=?,course_id=?,intake_date=?,status=?,payment_status=?,amount_paid=?,notes=? WHERE id=?")
        ->execute([$pid, $cid, $date, $status, $pay, $amt, $notes, $id]);
    $enrol = false;
    if ($status === 'Confirmed') {
        $enrol = ensureEnrolmentForRegistration($db, $id);
    }
    $regNo = $db->prepare("SELECT reg_no FROM registrations WHERE id=?");
    $regNo->execute([$id]);
    return ['ok' => true, 'id' => $id, 'reg_no' => (string)$regNo->fetchColumn(), 'status' => $status, 'enrolment_created' => $enrol];
}

function registerParticipantForCourse(PDO $db, int $participantId, int $courseId, string $intakeDate): array {
    $p = $db->prepare("SELECT id, full_name FROM participants WHERE id=?");
    $p->execute([$participantId]);
    $participant = $p->fetch(PDO::FETCH_ASSOC);
    if (!$participant) return ['ok' => false, 'error' => 'Participant not found.'];

    $c = $db->prepare("SELECT id, code, title, fee FROM courses WHERE id=?");
    $c->execute([$courseId]);
    $course = $c->fetch(PDO::FETCH_ASSOC);
    if (!$course) return ['ok' => false, 'error' => 'Course not found.'];

    if (!validateDate($intakeDate)) return ['ok' => false, 'error' => 'Intake date must be a valid date in YYYY-MM-DD format.'];

    $dup = findDuplicateRegistration($db, $participantId, $courseId, $intakeDate);
    if ($dup !== null) {
        return ['ok' => false, 'error' => "This participant is already registered for this course on that intake date ({$dup['reg_no']})."];
    }

    $regNo = generateRegNo($db);
    $db->prepare("INSERT INTO registrations (reg_no,participant_id,course_id,intake_date,status,payment_status,amount_paid,notes) VALUES (?,?,?,?,?,?,?,?)")
        ->execute([$regNo, $participantId, $courseId, $intakeDate, 'Confirmed', 'Pending', 0, 'Registered via AI assistant']);
    $newId = (int)$db->lastInsertId();
    $enrol = ensureEnrolmentForRegistration($db, $newId);

    return [
        'ok' => true,
        'id' => $newId,
        'reg_no' => $regNo,
        'status' => 'Confirmed',
        'enrolment_created' => $enrol,
        'participant_id' => (int)$participant['id'],
        'participant_name' => $participant['full_name'],
        'course_id' => (int)$course['id'],
        'course_code' => $course['code'],
        'course_title' => $course['title'],
        'intake_date' => $intakeDate,
    ];
}
