<?php
// ============================================================
// IMS v2 — Security Helpers  |  includes/security.php
// CSRF protection, session hardening, security headers,
// rate limiting, input sanitization
// ============================================================

/**
 * Configure secure session settings BEFORE session_start().
 * Call this at the very top of entry-point files.
 */
function secureSessionStart(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    // Enable secure cookies when served over HTTPS
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }

    session_start();
}

/**
 * Send security-related HTTP headers.
 */
function sendSecurityHeaders(): void {
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

// ── CSRF Protection ──────────────────────────────────────────

/**
 * Generate or retrieve the current CSRF token.
 */
function csrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) secureSessionStart();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field.
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

/**
 * Validate the submitted CSRF token against the session token.
 * Halts execution with 403 on failure.
 */
function csrfTokenValid(?string $submitted): bool {
    if (session_status() === PHP_SESSION_NONE) secureSessionStart();
    return is_string($submitted) && $submitted !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $submitted);
}

function csrfValidate(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    if (!$submitted || !hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
        http_response_code(403);
        die('<h2>403 — Invalid or missing security token</h2><p>Please go back and try again. Do not submit forms from external sites.</p>');
    }
}

// ── Rate Limiting (simple, session-based) ────────────────────

/**
 * Check rate limit for an action. Returns true if within limit.
 * $key     — unique key (e.g. 'login', 'register')
 * $maxAttempts — max allowed in $windowSeconds
 * $windowSeconds — sliding window duration
 */
function rateLimit(string $key, int $maxAttempts = 5, int $windowSeconds = 300): bool {
    if (session_status() === PHP_SESSION_NONE) secureSessionStart();
    $rk = 'rate_' . $key;
    $now = time();

    if (!isset($_SESSION[$rk]) || !is_array($_SESSION[$rk])) {
        $_SESSION[$rk] = [];
    }

    // Remove expired entries
    $_SESSION[$rk] = array_filter($_SESSION[$rk], fn($t) => $t > ($now - $windowSeconds));

    if (count($_SESSION[$rk]) >= $maxAttempts) {
        return false; // Rate limited
    }

    $_SESSION[$rk][] = $now;
    return true;
}

/**
 * Reset rate limit counter for a key (e.g. after successful login).
 */
function rateLimitReset(string $key): void {
    unset($_SESSION['rate_' . $key]);
}

// ── Input Validation Helpers ─────────────────────────────────

/**
 * Validate that a value is one of the allowed options (whitelist).
 */
function validateEnum(string $value, array $allowed, string $default = ''): string {
    return in_array($value, $allowed, true) ? $value : $default;
}

/**
 * Validate a date string is in Y-m-d format and is a real date.
 */
function validateDate(string $date): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * Sanitize a redirect URL — only allow internal relative paths.
 */
function sanitizeRedirect(string $url, string $fallback): string {
    $url = trim($url);
    if (!$url) return $fallback;
    // Must start with /ims/ and not contain protocol
    if (str_starts_with($url, '/ims/') && !str_contains($url, '://') && !str_contains($url, '\\')) {
        return $url;
    }
    return $fallback;
}

/**
 * Escape a string for safe use inside a JavaScript context.
 */
function jsEscape(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
