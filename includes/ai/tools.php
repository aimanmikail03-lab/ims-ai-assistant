<?php
require_once dirname(__DIR__) . '/security.php';
require_once dirname(__DIR__) . '/registration_helper.php';
require_once __DIR__ . '/privacy.php';

function ai_tool_log_action(string $name): ?string {
    $map = [
        'search_participants' => 'AI_SEARCH_PARTICIPANTS',
        'search_courses' => 'AI_SEARCH_COURSES',
        'search_registrations' => 'AI_SEARCH_REGISTRATIONS',
        'update_registration_status' => 'AI_UPDATE_REG_STATUS',
        'register_participant' => 'AI_REGISTER_PARTICIPANT',
    ];
    return $map[$name] ?? null;
}

function ai_tool_table(string $name): string {
    $map = [
        'search_participants' => 'participants',
        'search_courses' => 'courses',
        'search_registrations' => 'registrations',
        'update_registration_status' => 'registrations',
        'register_participant' => 'registrations',
    ];
    return $map[$name] ?? '';
}

function ai_tool_is_write(string $name): bool {
    return in_array($name, ['update_registration_status', 'register_participant'], true);
}

function ai_tool_schemas(): array {
    return [
        [
            'type' => 'function',
            'function' => [
                'name' => 'search_participants',
                'description' => 'Search IMS participant records by a free-text term (name, organisation or IC number), optionally limited to participants registered for one course. Returns up to 10 participants with their id, name, masked IC number and organisation.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Text to look for in participant name, organisation or IC number. May be an empty string when course_id is supplied.'],
                        'course_id' => ['type' => 'integer', 'description' => 'Optional course id. Only participants registered for this course are returned.'],
                    ],
                    'required' => ['search'],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'search_courses',
                'description' => 'Search IMS course records by a free-text term (course code, title, category or venue), optionally filtered by course status. Returns up to 10 courses with id, code, title, venue, fee and status.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Text to look for in course code, title, category or venue. May be an empty string when status is supplied.'],
                        'status' => ['type' => 'string', 'enum' => ['Active', 'Inactive'], 'description' => 'Optional course status filter.'],
                    ],
                    'required' => ['search'],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'search_registrations',
                'description' => 'Search IMS registration records. Supply at least one filter: participant_id (from search_participants), course_id (course id from search_courses or a course code such as ADG-002), or status. Returns up to 10 registrations with reg_no, participant name, course code, intake date and status.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'participant_id' => ['type' => 'integer', 'description' => 'Participant id returned by search_participants.'],
                        'course_id' => ['type' => 'string', 'description' => 'Course id as text (from search_participants or search_courses) or a course code such as ADG-002.'],
                        'status' => ['type' => 'string', 'enum' => ['Registered', 'Confirmed', 'Cancelled'], 'description' => 'Optional registration status filter.'],
                    ],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'update_registration_status',
                'description' => 'Propose a new status for an existing registration. This is a write action: the application shows a confirmation card and only changes the registration after the administrator confirms. registration_id is the registration number (reg_no) exactly as shown in search results, which may look like REG-2026-001 or ADGEA-001-005.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'registration_id' => ['type' => 'string', 'description' => 'Registration number (reg_no) shown in registration search results, for example REG-2026-001 or ADGEA-001-005.'],
                        'new_status' => ['type' => 'string', 'enum' => ['Registered', 'Confirmed', 'Cancelled'], 'description' => 'The new status for the registration.'],
                    ],
                    'required' => ['registration_id', 'new_status'],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'register_participant',
                'description' => 'Propose registering an existing participant for a course on an intake date. This is a write action: the application shows a confirmation card and only after the administrator confirms does it create a Confirmed registration and the matching enrolment record. Use search_participants and search_courses first to obtain the participant id and course id. No new participant accounts are created.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'participant_id' => ['type' => 'integer', 'description' => 'Existing participant id returned by search_participants.'],
                        'course_id' => ['type' => 'string', 'description' => 'Existing course id as text or a course code such as ADG-002, from search_courses.'],
                        'intake_date' => ['type' => 'string', 'description' => 'Intake date in YYYY-MM-DD format, for example 2026-08-28.'],
                    ],
                    'required' => ['participant_id', 'course_id', 'intake_date'],
                ],
            ],
        ],
    ];
}

function ai_like_escape(string $term): string {
    return addcslashes($term, '%_\\');
}

function ai_format_date(?string $date): string {
    $date = trim((string)$date);
    $ts = $date !== '' ? strtotime($date) : false;
    return $ts ? date('d M Y', $ts) : $date;
}

function ai_match_enum($value, array $allowed): ?string {
    if (!is_string($value)) return null;
    $v = strtolower(trim($value));
    foreach ($allowed as $opt) {
        if (strtolower($opt) === $v) return $opt;
    }
    return null;
}

function ai_is_int_like($value): bool {
    if (is_int($value)) return true;
    if (is_string($value) && preg_match('/^\d+$/', trim($value))) return true;
    return false;
}

function ai_resolve_participant(PDO $db, $value): ?array {
    if (!ai_is_int_like($value)) return null;
    $id = (int)$value;
    if ($id <= 0) return null;
    $stmt = $db->prepare("SELECT id, full_name, organization FROM participants WHERE id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function ai_resolve_course(PDO $db, $value): ?array {
    if (ai_is_int_like($value)) {
        $stmt = $db->prepare("SELECT id, code, title, category, venue, fee, status FROM courses WHERE id=?");
        $stmt->execute([(int)$value]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
    if (is_string($value)) {
        $code = trim($value);
        if ($code === '' || strlen($code) > 40) return null;
        $stmt = $db->prepare("SELECT id, code, title, category, venue, fee, status FROM courses WHERE code=? COLLATE NOCASE");
        $stmt->execute([$code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
    return null;
}

function ai_unknown_args(array $args, array $allowed): ?string {
    $extra = array_values(array_diff(array_keys($args), $allowed));
    if ($extra) return 'Unexpected input field(s): ' . implode(', ', array_map('strval', array_slice($extra, 0, 4))) . '.';
    return null;
}

function ai_validate_tool_call(PDO $db, string $name, array $args): array {
    $action = ai_tool_log_action($name);
    if ($action === null) {
        return ['ok' => false, 'known' => false, 'action' => null, 'error' => 'That tool is not on the approved list.'];
    }
    $fail = fn(string $msg) => ['ok' => false, 'known' => true, 'action' => $action, 'error' => $msg];

    if ($name === 'search_participants') {
        $extra = ai_unknown_args($args, ['search', 'course_id']);
        if ($extra) return $fail($extra);
        $term = $args['search'] ?? '';
        if (!is_string($term) && !is_int($term)) return $fail('search must be text.');
        $term = trim((string)$term);
        if (strlen($term) > 100) return $fail('search must be 100 characters or fewer.');
        $courseId = null;
        if (isset($args['course_id']) && $args['course_id'] !== null && $args['course_id'] !== '') {
            $course = ai_resolve_course($db, $args['course_id']);
            if (!$course) return $fail('Course not found for course_id.');
            $courseId = (int)$course['id'];
        }
        if ($term === '' && $courseId === null) return $fail('Provide a search term or a course filter.');
        return ['ok' => true, 'known' => true, 'action' => $action, 'is_write' => false, 'args' => ['search' => $term, 'course_id' => $courseId], 'preview' => null];
    }

    if ($name === 'search_courses') {
        $extra = ai_unknown_args($args, ['search', 'status']);
        if ($extra) return $fail($extra);
        $term = $args['search'] ?? '';
        if (!is_string($term) && !is_int($term)) return $fail('search must be text.');
        $term = trim((string)$term);
        if (strlen($term) > 100) return $fail('search must be 100 characters or fewer.');
        $status = null;
        if (isset($args['status']) && $args['status'] !== null && $args['status'] !== '') {
            $status = ai_match_enum($args['status'], ['Active', 'Inactive']);
            if ($status === null) return $fail('Status must be Active or Inactive.');
        }
        if ($term === '' && $status === null) return $fail('Provide a search term or a status filter.');
        return ['ok' => true, 'known' => true, 'action' => $action, 'is_write' => false, 'args' => ['search' => $term, 'status' => $status], 'preview' => null];
    }

    if ($name === 'search_registrations') {
        $extra = ai_unknown_args($args, ['participant_id', 'course_id', 'status']);
        if ($extra) return $fail($extra);
        $participantId = null;
        $courseId = null;
        $status = null;
        if (isset($args['participant_id']) && $args['participant_id'] !== null && $args['participant_id'] !== '') {
            $participant = ai_resolve_participant($db, $args['participant_id']);
            if (!$participant) return $fail('Participant not found for participant_id.');
            $participantId = (int)$participant['id'];
        }
        if (isset($args['course_id']) && $args['course_id'] !== null && $args['course_id'] !== '') {
            $course = ai_resolve_course($db, $args['course_id']);
            if (!$course) return $fail('Course not found for course_id.');
            $courseId = (int)$course['id'];
        }
        if (isset($args['status']) && $args['status'] !== null && $args['status'] !== '') {
            $status = ai_match_enum($args['status'], REG_STATUSES);
            if ($status === null) return $fail('Status must be Registered, Confirmed or Cancelled.');
        }
        if ($participantId === null && $courseId === null && $status === null) return $fail('Provide a participant, a course, or a status to search registrations.');
        return ['ok' => true, 'known' => true, 'action' => $action, 'is_write' => false, 'args' => ['participant_id' => $participantId, 'course_id' => $courseId, 'status' => $status], 'preview' => null];
    }

    if ($name === 'update_registration_status') {
        $extra = ai_unknown_args($args, ['registration_id', 'new_status']);
        if ($extra) return $fail($extra);
        $regNo = $args['registration_id'] ?? '';
        if (!is_string($regNo)) return $fail('registration_id must be the registration number shown in search results.');
        $regNo = strtoupper(trim($regNo));
        if ($regNo === '' || strlen($regNo) > 40 || !preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/', $regNo)) return $fail('registration_id must be a valid registration number (letters, digits, hyphen or underscore).');
        $newStatus = ai_match_enum($args['new_status'] ?? '', REG_STATUSES);
        if ($newStatus === null) return $fail('New status must be Registered, Confirmed or Cancelled.');

        $stmt = $db->prepare("SELECT r.id, r.reg_no, r.participant_id, r.course_id, r.intake_date, r.status,
                                     p.full_name, c.code AS course_code, c.title AS course_title
                              FROM registrations r
                              JOIN participants p ON p.id = r.participant_id
                              JOIN courses c ON c.id = r.course_id
                              WHERE r.reg_no = ?");
        $stmt->execute([$regNo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return $fail("Registration $regNo was not found.");
        if ($row['status'] === $newStatus) return $fail("Registration $regNo already has status $newStatus.");

        $enrol = $db->prepare("SELECT COUNT(*) FROM enrolments WHERE registration_id=?");
        $enrol->execute([(int)$row['id']]);
        $hasEnrol = (int)$enrol->fetchColumn() > 0;
        if ($newStatus === 'Confirmed') {
            $note = $hasEnrol
                ? 'This registration already has an enrolment record; confirming will update the registration status.'
                : 'Confirming will also create the matching enrolment record for this registration.';
        } else {
            $note = $hasEnrol
                ? 'Confirming will update the registration status. The existing enrolment record is not changed.'
                : 'Confirming will update the registration status.';
        }
        $preview = [
            'tool' => $name,
            'record_id' => (int)$row['id'],
            'title' => 'Update registration status',
            'badge' => 'Needs confirmation',
            'fields' => [
                ['label' => 'Registration', 'value' => $row['reg_no'], 'strong' => true],
                ['label' => 'Participant', 'value' => $row['full_name']],
                ['label' => 'Course', 'value' => $row['course_code'] . ' · ' . $row['course_title']],
                ['label' => 'Intake date', 'value' => ai_format_date($row['intake_date'])],
            ],
            'current' => ['label' => 'Current', 'value' => $row['status']],
            'proposed' => ['label' => 'Proposed', 'value' => $newStatus],
            'note' => $note,
            'confirm_label' => 'Confirm change',
            'cancel_label' => 'Cancel',
        ];
        return ['ok' => true, 'known' => true, 'action' => $action, 'is_write' => true, 'args' => ['registration_id' => $row['reg_no'], 'new_status' => $newStatus], 'preview' => $preview];
    }

    if ($name === 'register_participant') {
        $extra = ai_unknown_args($args, ['participant_id', 'course_id', 'intake_date']);
        if ($extra) return $fail($extra);
        $participant = ai_resolve_participant($db, $args['participant_id'] ?? null);
        if (!$participant) return $fail('Participant not found for participant_id.');
        $course = ai_resolve_course($db, $args['course_id'] ?? null);
        if (!$course) return $fail('Course not found for course_id.');
        $date = $args['intake_date'] ?? '';
        if (!is_string($date)) return $fail('Intake date must be a valid date in YYYY-MM-DD format.');
        $date = trim($date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !validateDate($date)) {
            return $fail('Intake date must be a valid date in YYYY-MM-DD format.');
        }
        $dup = findDuplicateRegistration($db, (int)$participant['id'], (int)$course['id'], $date);
        if ($dup !== null) {
            return $fail("This participant is already registered for this course on that intake date ({$dup['reg_no']}).");
        }
        $preview = [
            'tool' => $name,
            'record_id' => 0,
            'title' => 'Register participant for course',
            'badge' => 'Needs confirmation',
            'fields' => [
                ['label' => 'Participant', 'value' => $participant['full_name'], 'strong' => true],
                ['label' => 'Participant ID', 'value' => (string)$participant['id']],
                ['label' => 'Course', 'value' => $course['code'] . ' · ' . $course['title']],
                ['label' => 'Intake date', 'value' => ai_format_date($date)],
            ],
            'current' => ['label' => 'Current', 'value' => 'Not registered'],
            'proposed' => ['label' => 'Proposed', 'value' => 'Confirmed'],
            'note' => 'Confirming will create the new registration and the matching enrolment record for this participant.',
            'confirm_label' => 'Confirm change',
            'cancel_label' => 'Cancel',
        ];
        return ['ok' => true, 'known' => true, 'action' => $action, 'is_write' => true, 'args' => ['participant_id' => (int)$participant['id'], 'course_id' => (int)$course['id'], 'intake_date' => $date], 'preview' => $preview];
    }

    return $fail('That tool is not on the approved list.');
}

function ai_execute_read_tool(PDO $db, string $name, array $args): array {
    $max = (int)ai_config()['max_results'];
    $limit = $max + 1;

    if ($name === 'search_participants') {
        $term = (string)($args['search'] ?? '');
        $courseId = $args['course_id'] ?? null;
        $params = [];
        $sql = "SELECT p.id, p.full_name, p.ic_no, p.organization FROM participants p";
        $where = [];
        if ($courseId !== null) {
            $sql .= " JOIN registrations r ON r.participant_id = p.id";
            $where[] = "r.course_id = ?";
            $params[] = (int)$courseId;
        }
        if ($term !== '') {
            $like = '%' . ai_like_escape($term) . '%';
            $where[] = "(p.full_name LIKE ? ESCAPE '\\' OR p.organization LIKE ? ESCAPE '\\' OR p.ic_no LIKE ? ESCAPE '\\')";
            array_push($params, $like, $like, $like);
        }
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);
        $sql .= ($courseId !== null ? " GROUP BY p.id, p.full_name, p.ic_no, p.organization" : "") . " ORDER BY p.full_name LIMIT $limit";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $hasMore = count($raw) > $max;
        if ($hasMore) $raw = array_slice($raw, 0, $max);
        $rows = [];
        foreach ($raw as $r) {
            $rows[] = [
                'id' => (int)$r['id'],
                'full_name' => $r['full_name'],
                'ic_masked' => maskIc($r['ic_no']),
                'organization' => (string)($r['organization'] ?? ''),
            ];
        }
        $n = count($rows);
        $label = $n === 1 ? '1 participant' : "$n participants";
        $what = $term !== '' ? 'matching "' . $term . '"' : '';
        if ($courseId !== null) {
            $c = $db->prepare("SELECT code FROM courses WHERE id=?");
            $c->execute([(int)$courseId]);
            $code = (string)($c->fetchColumn() ?: $courseId);
            $what = trim($what . " registered for course $code");
        }
        $caption = $n > 0 ? "Found $label" . ($what !== '' ? ' ' . $what : '') . '.' : "No participants found" . ($what !== '' ? ' ' . $what : '') . '.';
        return [
            'ok' => true, 'tool' => $name, 'title' => 'Participant records', 'caption' => $caption,
            'columns' => [
                ['key' => 'full_name', 'label' => 'Participant'],
                ['key' => 'id', 'label' => 'ID'],
                ['key' => 'ic_masked', 'label' => 'IC (masked)'],
                ['key' => 'organization', 'label' => 'Organisation'],
            ],
            'rows' => $rows, 'llm_rows' => $rows, 'count' => $n, 'has_more' => $hasMore,
        ];
    }

    if ($name === 'search_courses') {
        $term = (string)($args['search'] ?? '');
        $status = $args['status'] ?? null;
        $params = [];
        $where = [];
        $sql = "SELECT id, code, title, venue, status, fee FROM courses";
        if ($term !== '') {
            $like = '%' . ai_like_escape($term) . '%';
            $where[] = "(code LIKE ? ESCAPE '\\' OR title LIKE ? ESCAPE '\\' OR category LIKE ? ESCAPE '\\' OR venue LIKE ? ESCAPE '\\')";
            array_push($params, $like, $like, $like, $like);
        }
        if ($status !== null) {
            $where[] = "status = ?";
            $params[] = $status;
        }
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);
        $sql .= " ORDER BY code LIMIT $limit";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $hasMore = count($raw) > $max;
        if ($hasMore) $raw = array_slice($raw, 0, $max);
        $rows = [];
        foreach ($raw as $r) {
            $rows[] = [
                'id' => (int)$r['id'],
                'code' => $r['code'],
                'title' => $r['title'],
                'venue' => (string)($r['venue'] ?? ''),
                'status' => $r['status'],
                'fee' => number_format((float)$r['fee'], 2),
            ];
        }
        $n = count($rows);
        $label = $n === 1 ? '1 course' : "$n courses";
        $what = $term !== '' ? 'matching "' . $term . '"' : '';
        if ($status !== null) $what = trim($what . " with status $status");
        $caption = $n > 0 ? "Found $label" . ($what !== '' ? ' ' . $what : '') . '.' : "No courses found" . ($what !== '' ? ' ' . $what : '') . '.';
        $llmRows = array_map(fn($r) => ['id' => $r['id'], 'code' => $r['code'], 'title' => $r['title'], 'status' => $r['status'], 'fee' => $r['fee']], $rows);
        return [
            'ok' => true, 'tool' => $name, 'title' => 'Course records', 'caption' => $caption,
            'columns' => [
                ['key' => 'title', 'label' => 'Course'],
                ['key' => 'code', 'label' => 'Code'],
                ['key' => 'id', 'label' => 'ID'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'venue', 'label' => 'Venue'],
                ['key' => 'fee', 'label' => 'Fee (RM)'],
            ],
            'rows' => $rows, 'llm_rows' => $llmRows, 'count' => $n, 'has_more' => $hasMore,
        ];
    }

    if ($name === 'search_registrations') {
        $participantId = $args['participant_id'] ?? null;
        $courseId = $args['course_id'] ?? null;
        $status = $args['status'] ?? null;
        $where = [];
        $params = [];
        if ($participantId !== null) { $where[] = "r.participant_id = ?"; $params[] = (int)$participantId; }
        if ($courseId !== null) { $where[] = "r.course_id = ?"; $params[] = (int)$courseId; }
        if ($status !== null) { $where[] = "r.status = ?"; $params[] = $status; }
        $sql = "SELECT r.id, r.reg_no, r.status, r.intake_date, r.payment_status,
                       p.full_name, p.id AS participant_id, c.code AS course_code, c.title AS course_title, c.id AS course_id
                FROM registrations r
                JOIN participants p ON p.id = r.participant_id
                JOIN courses c ON c.id = r.course_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY r.reg_no LIMIT $limit";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $hasMore = count($raw) > $max;
        if ($hasMore) $raw = array_slice($raw, 0, $max);
        $rows = [];
        $llmRows = [];
        foreach ($raw as $r) {
            $rows[] = [
                'reg_no' => $r['reg_no'],
                'status' => $r['status'],
                'full_name' => $r['full_name'],
                'course_code' => $r['course_code'],
                'course_title' => $r['course_title'],
                'intake_date' => ai_format_date($r['intake_date']),
            ];
            $llmRows[] = [
                'reg_no' => $r['reg_no'],
                'status' => $r['status'],
                'participant_id' => (int)$r['participant_id'],
                'full_name' => $r['full_name'],
                'course_id' => (int)$r['course_id'],
                'course_code' => $r['course_code'],
                'intake_date' => $r['intake_date'],
            ];
        }
        $n = count($rows);
        $label = $n === 1 ? '1 registration' : "$n registrations";
        $what = [];
        if ($participantId !== null) {
            $p = $db->prepare("SELECT full_name FROM participants WHERE id=?");
            $p->execute([(int)$participantId]);
            $what[] = 'for participant ' . ($p->fetchColumn() ?: $participantId);
        }
        if ($courseId !== null) {
            $c = $db->prepare("SELECT code FROM courses WHERE id=?");
            $c->execute([(int)$courseId]);
            $what[] = 'for course ' . ($c->fetchColumn() ?: $courseId);
        }
        if ($status !== null) $what[] = 'with status ' . $status;
        $desc = implode(' ', $what);
        $caption = $n > 0 ? "Found $label $desc." : "No registrations found $desc.";
        return [
            'ok' => true, 'tool' => $name, 'title' => 'Registration records', 'caption' => $caption,
            'columns' => [
                ['key' => 'reg_no', 'label' => 'Reg. No.'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'full_name', 'label' => 'Participant'],
                ['key' => 'course_code', 'label' => 'Course'],
                ['key' => 'course_title', 'label' => 'Course title'],
                ['key' => 'intake_date', 'label' => 'Intake date'],
            ],
            'rows' => $rows, 'llm_rows' => $llmRows, 'count' => $n, 'has_more' => $hasMore,
        ];
    }

    return ['ok' => false, 'error' => 'Unsupported read tool.'];
}

function ai_apply_update_registration_status(PDO $db, array $args): array {
    $regNo = strtoupper(trim((string)($args['registration_id'] ?? '')));
    $newStatus = (string)($args['new_status'] ?? '');
    $stmt = $db->prepare("SELECT r.id, r.reg_no, r.participant_id, r.course_id, r.intake_date, r.status, r.payment_status, r.amount_paid, r.notes,
                                 p.full_name, c.code AS course_code, c.title AS course_title
                          FROM registrations r
                          JOIN participants p ON p.id = r.participant_id
                          JOIN courses c ON c.id = r.course_id
                          WHERE r.reg_no = ?");
    $stmt->execute([$regNo]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return ['ok' => false, 'error' => "Registration $regNo was not found."];
    if ($row['status'] === $newStatus) return ['ok' => false, 'error' => "Registration $regNo already has status $newStatus."];

    $res = updateRegistration($db, (int)$row['id'], [
        'participant_id' => $row['participant_id'],
        'course_id' => $row['course_id'],
        'intake_date' => $row['intake_date'],
        'status' => $newStatus,
        'payment_status' => $row['payment_status'],
        'amount_paid' => $row['amount_paid'],
        'notes' => $row['notes'],
    ]);
    if (empty($res['ok'])) return ['ok' => false, 'error' => $res['error'] ?? 'Update failed.'];

    return [
        'ok' => true,
        'id' => (int)$row['id'],
        'reg_no' => $row['reg_no'],
        'old_status' => $row['status'],
        'new_status' => $res['status'],
        'enrolment_created' => (bool)$res['enrolment_created'],
        'participant_name' => $row['full_name'],
        'course_code' => $row['course_code'],
        'course_title' => $row['course_title'],
        'intake_date' => $row['intake_date'],
    ];
}

function ai_apply_register_participant(PDO $db, array $args): array {
    $pid = (int)($args['participant_id'] ?? 0);
    $cid = (int)($args['course_id'] ?? 0);
    $date = (string)($args['intake_date'] ?? '');
    return registerParticipantForCourse($db, $pid, $cid, $date);
}
