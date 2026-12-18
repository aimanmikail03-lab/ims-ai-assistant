<?php
declare(strict_types=1);

$base = 'http://127.0.0.1:8080';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--base=')) $base = rtrim(substr($arg, 7), '/');
}
$root = dirname(__DIR__);
$dbPath = $root . '/database/ims.db';
$adminUser = getenv('IMS_TEST_ADMIN_USER') ?: 'admin';
$adminPass = getenv('IMS_TEST_ADMIN_PASS') ?: 'CentexsAdmin!2026';
$participantUser = 'it_part_' . getmypid();
$participantPass = 'ItPass!234';

$pass = 0;
$fail = 0;
$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ims_http_test_' . getmypid();
@mkdir($tmpDir, 0700, true);
$backup = $tmpDir . DIRECTORY_SEPARATOR . 'ims.db.backup';
$restoreNeeded = false;

function it_ok($cond, string $msg): void {
    global $pass, $fail;
    if ($cond) {
        $pass++;
        return;
    }
    $fail++;
    echo "      FAIL: $msg\n";
}

function it_eq($expected, $actual, string $msg): void {
    if ($expected === $actual) {
        it_ok(true, $msg);
        return;
    }
    it_ok(false, $msg . ' | expected ' . var_export($expected, true) . ' got ' . var_export($actual, true));
}

function it_case(string $name, callable $fn): void {
    global $fail;
    $before = $fail;
    try {
        $fn();
    } catch (Throwable $e) {
        it_ok(false, 'Uncaught ' . get_class($e) . ': ' . $e->getMessage());
    }
    echo (($fail === $before) ? 'PASS  ' : 'FAIL  ') . $name . "\n";
}

function it_http(string $jar, string $method, string $url, array $headers = [], $body = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $rawHeaders = [];
    curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $line) use (&$rawHeaders) {
        $len = strlen($line);
        $trim = trim($line);
        if ($trim !== '' && str_contains($trim, ':')) {
            [$name, $value] = explode(':', $trim, 2);
            $rawHeaders[strtolower(trim($name))] = trim($value);
        }
        return $len;
    });
    $resp = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($resp === false || $errno !== 0) {
        return ['status' => 0, 'headers' => $rawHeaders, 'body' => '', 'json' => null, 'error' => $err ?: ('curl_' . $errno)];
    }
    return ['status' => $status, 'headers' => $rawHeaders, 'body' => (string)$resp, 'json' => json_decode((string)$resp, true)];
}

function it_api(string $jar, string $base, string $csrf, array $payload, ?string $rawBody = null, bool $sendCsrf = true): array {
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($sendCsrf) $headers[] = 'X-CSRF-Token: ' . $csrf;
    $body = $rawBody !== null ? $rawBody : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return it_http($jar, 'POST', $base . '/ims/api/chat.php', $headers, $body);
}

function it_login(string $jar, string $base, string $user, string $pass): array {
    $get = it_http($jar, 'GET', $base . '/ims/login.php');
    if (!preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/', $get['body'], $m)) {
        return ['ok' => false, 'step' => 'token', 'response' => $get];
    }
    $token = $m[1];
    $post = it_http($jar, 'POST', $base . '/ims/login.php', ['Content-Type: application/x-www-form-urlencoded'], http_build_query([
        'csrf_token' => $token, 'username' => $user, 'password' => $pass, 'next' => '',
    ]));
    return ['ok' => $post['status'] === 302, 'status' => $post['status'], 'location' => $post['headers']['location'] ?? '', 'token' => $token, 'response' => $post];
}

function it_create_participant(string $dbPath, string $username, string $password): void {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->prepare("INSERT INTO users (username,password_hash,role,participant_id,email,display_name,is_active) VALUES (?,?,'participant',1,?,?,1)");
    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $username . '@example.test', 'Integration Test Participant']);
    $pdo = null;
}

try {
    if (!extension_loaded('curl')) throw new RuntimeException('PHP curl extension is required');
    if (!is_file($dbPath)) throw new RuntimeException('Database not found at ' . $dbPath);
    if (!copy($dbPath, $backup)) throw new RuntimeException('Could not back up database');
    $restoreNeeded = true;
    it_create_participant($dbPath, $participantUser, $participantPass);

    $up = it_http($tmpDir . '/probe.cookie', 'GET', $base . '/ims/login.php');
    if ($up['status'] !== 200) throw new RuntimeException('Server not reachable at ' . $base . ' (status ' . $up['status'] . ')');

    $adminJar = $tmpDir . '/admin.cookie';
    $anonJar = $tmpDir . '/anon.cookie';
    $partJar = $tmpDir . '/participant.cookie';

    it_case('security guards: method, authentication, role and CSRF', function () use ($base, $tmpDir, $adminJar, $anonJar, $partJar, $adminUser, $adminPass, $participantUser, $participantPass) {
        $anon = it_http($anonJar, 'GET', $base . '/ims/api/chat.php');
        it_eq(405, $anon['status'], 'GET on API is rejected');
        it_eq('method_not_allowed', $anon['json']['error'] ?? null, 'GET rejection is JSON method_not_allowed');
        it_ok(isset($anon['headers']['allow']) && stripos($anon['headers']['allow'], 'POST') !== false, 'GET rejection advertises Allow POST');

        $unauth = it_api($anonJar, $base, '', ['action' => 'message', 'message' => 'hello'], null, false);
        it_eq(401, $unauth['status'], 'unauthenticated POST is 401');
        it_eq('unauthenticated', $unauth['json']['error'] ?? null, 'unauthenticated body error');

        $login = it_login($adminJar, $base, $adminUser, $adminPass);
        it_ok($login['ok'], 'admin login posts and redirects');
        it_eq('/ims/index.php', $login['location'] ?? '', 'admin login lands on dashboard');
        if (!$login['ok']) throw new RuntimeException('Admin login failed: ' . substr($login['response']['body'] ?? '', 0, 300));

        $page = it_http($adminJar, 'GET', $base . '/ims/index.php');
        it_eq(200, $page['status'], 'admin dashboard loads');
        it_ok(str_contains($page['body'], 'id="imsAi"'), 'dashboard renders assistant widget');
        if (!preg_match('/id="imsAi"[^>]*data-csrf="([a-f0-9]{64})"/', $page['body'], $m)) {
            throw new RuntimeException('Widget CSRF token not found in dashboard');
        }
        $csrf = $m[1];
        it_eq(64, strlen($csrf), 'widget CSRF token is 64 hex characters');
        it_ok(str_contains($page['body'], '/ims/public/assets/ai/chat_widget.css'), 'dashboard links widget CSS');
        it_ok(str_contains($page['body'], '/ims/public/assets/ai/chat_widget.js'), 'dashboard loads widget JS');
        it_ok(str_contains($page['body'], 'id="imsAiToggle"'), 'dashboard renders widget toggle');
        it_ok(str_contains($page['body'], 'id="imsAiForm"'), 'dashboard renders widget form');

        $regs = it_http($adminJar, 'GET', $base . '/ims/pages/registrations.php');
        it_eq(200, $regs['status'], 'registrations page loads');
        it_ok(str_contains($regs['body'], 'id="imsAi"'), 'widget also present on registrations page');

        $css = it_http($tmpDir . '/asset.cookie', 'GET', $base . '/ims/public/assets/ai/chat_widget.css');
        it_eq(200, $css['status'], 'widget CSS is served');
        it_ok(str_contains($css['body'], '.ims-ai-panel'), 'served CSS contains widget rules');
        $js = it_http($tmpDir . '/asset.cookie', 'GET', $base . '/ims/public/assets/ai/chat_widget.js');
        it_eq(200, $js['status'], 'widget JS is served');
        it_ok(str_contains($js['body'], 'imsAiMessages'), 'served JS contains widget code');

        $noCsrf = it_api($adminJar, $base, '', ['action' => 'message', 'message' => 'hello'], null, false);
        it_eq(403, $noCsrf['status'], 'missing CSRF token is 403');
        it_eq('csrf', $noCsrf['json']['error'] ?? null, 'missing CSRF error body');
        $badCsrf = it_api($adminJar, $base, str_repeat('a', 64), ['action' => 'message', 'message' => 'hello']);
        it_eq(403, $badCsrf['status'], 'wrong CSRF token is 403');
        it_eq('csrf', $badCsrf['json']['error'] ?? null, 'wrong CSRF error body');

        $badJson = it_api($adminJar, $base, $csrf, [], '{bad json');
        it_eq(400, $badJson['status'], 'malformed JSON is 400');
        it_eq('bad_request', $badJson['json']['error'] ?? null, 'malformed JSON error body');

        $badAction = it_api($adminJar, $base, $csrf, ['action' => 'do_something_else']);
        it_eq(400, $badAction['status'], 'unknown action is 400');
        it_eq('invalid_action', $badAction['json']['error'] ?? null, 'unknown action error body');

        $emptyMsg = it_api($adminJar, $base, $csrf, ['action' => 'message', 'message' => '   ']);
        it_eq(400, $emptyMsg['status'], 'blank message is 400');
        it_eq('empty_message', $emptyMsg['json']['error'] ?? null, 'blank message error body');

        $badToken = it_api($adminJar, $base, $csrf, ['action' => 'confirm', 'token' => 'not-a-token']);
        it_eq(400, $badToken['status'], 'malformed confirmation token is 400');
        it_eq('invalid_token', $badToken['json']['error'] ?? null, 'malformed token error body');

        $unknownToken = it_api($adminJar, $base, $csrf, ['action' => 'confirm', 'token' => str_repeat('b', 32)]);
        it_eq(200, $unknownToken['status'], 'unknown confirmation token handled as expired');
        it_eq('expired', $unknownToken['json']['error'] ?? null, 'unknown token error is expired');
        it_ok(!empty($unknownToken['json']['blocks'][0]['text']), 'unknown token returns a notice block');
        it_ok(!isset($unknownToken['json']['result']), 'unknown token returns no data');

        $cancelUnknown = it_api($adminJar, $base, $csrf, ['action' => 'cancel', 'token' => str_repeat('c', 32)]);
        it_eq(200, $cancelUnknown['status'], 'unknown cancel token handled as expired');
        it_eq('expired', $cancelUnknown['json']['error'] ?? null, 'unknown cancel token error is expired');

        $plogin = it_login($partJar, $base, $participantUser, $participantPass);
        it_ok($plogin['ok'], 'participant login works');
        $ptoken = $plogin['token'] ?? '';
        $forbidden = it_api($partJar, $base, $ptoken, ['action' => 'message', 'message' => 'hello']);
        it_eq(403, $forbidden['status'], 'participant is blocked from assistant API');
        it_eq('forbidden', $forbidden['json']['error'] ?? null, 'participant rejection error body');

        $loginPage = it_http($tmpDir . '/anon2.cookie', 'GET', $base . '/ims/login.php');
        it_ok(!str_contains($loginPage['body'], 'id="imsAi"'), 'public login page has no assistant widget');
        it_ok(!str_contains($loginPage['body'], 'chat_widget.js'), 'public login page does not load widget JS');
    });

    it_case('rate limiting: 30 accepted, 31st rejected in window', function () use ($base, $tmpDir, $adminUser, $adminPass) {
        $jar = $tmpDir . '/ratelimit.cookie';
        $login = it_login($jar, $base, $adminUser, $adminPass);
        it_ok($login['ok'], 'rate-limit test admin login succeeds');
        if (!$login['ok']) return;
        $page = it_http($jar, 'GET', $base . '/ims/index.php');
        if (!preg_match('/id="imsAi"[^>]*data-csrf="([a-f0-9]{64})"/', $page['body'], $m)) {
            it_ok(false, 'rate-limit test could not obtain CSRF token');
            return;
        }
        $csrf = $m[1];
        $accepted = 0;
        $lastStatus = 0;
        $lastJson = null;
        for ($i = 1; $i <= 30; $i++) {
            $r = it_api($jar, $base, $csrf, ['action' => 'none']);
            if ($r['status'] === 400) $accepted++;
            $lastStatus = $r['status'];
            $lastJson = $r['json'];
        }
        it_eq(30, $accepted, 'first 30 requests in the window pass rate limiting');
        it_eq(400, $lastStatus, '30th request is still handled normally');
        $over = it_api($jar, $base, $csrf, ['action' => 'none']);
        it_eq(429, $over['status'], '31st request is 429');
        it_eq('rate_limited', $over['json']['error'] ?? null, '429 error body');
        it_eq('notice', $over['json']['blocks'][0]['type'] ?? null, '429 includes a notice block');
        it_eq('warning', $over['json']['blocks'][0]['kind'] ?? null, '429 notice kind is warning');
    });

    it_case('authenticated read-only capability probe (no model dependency)', function () use ($base, $tmpDir, $adminUser, $adminPass) {
        $jar = $tmpDir . '/probe.cookie';
        $login = it_login($jar, $base, $adminUser, $adminPass);
        it_ok($login['ok'], 'probe admin login succeeds');
        if (!$login['ok']) return;
        $page = it_http($jar, 'GET', $base . '/ims/pages/registrations.php');
        it_eq(200, $page['status'], 'probe registrations page HTTP 200');
        it_ok(!preg_match('/Fatal error|Warning:|Parse error/i', $page['body']), 'registrations page renders without PHP errors');
        it_ok(str_contains($page['body'], 'IMS Assistant'), 'assistant widget label rendered');
        it_ok(str_contains($page['body'], 'data-endpoint="/ims/api/chat.php"'), 'widget points at chat endpoint');
    });
} catch (Throwable $e) {
    it_ok(false, 'Integration setup/runtime error: ' . $e->getMessage());
} finally {
    if ($restoreNeeded) {
        copy($backup, $dbPath);
        foreach ([$dbPath . '-wal', $dbPath . '-shm'] as $side) {
            if (is_file($side)) @unlink($side);
        }
    }
    if (is_dir($tmpDir)) {
        foreach (glob($tmpDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            if (is_file($f)) @unlink($f);
        }
        @rmdir($tmpDir);
    }
}

echo "\n" . ($fail === 0 ? 'OK' : 'FAILED') . ': ' . $pass . ' assertions passed, ' . $fail . " failed\n";
exit($fail === 0 ? 0 : 1);
