<?php
/**
 * Authentication, session, CSRF, and role helpers.
 * Every page (except login) starts with:
 *   $user = requireLogin($pdo);            // any logged-in user
 *   requireRole($user, ['Admin']);         // admin-only pages
 */

require_once __DIR__ . '/validation.php';

// SESSION SETUP. Cookie options are set before session_start:
// httponly (no JavaScript access), samesite Lax, secure under HTTPS.
// The cookie carries only the session id; the server holds the trusted data.
function startSecureSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrfToken()
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . escapeHtml(csrfToken()) . '">';
}

// CSRF CHECK. Every state-changing form carries a hidden token from the
// session. Compared with hash_equals (constant time). Fail = 403 before
// anything is written.
function verifyCsrfToken($source)
{
    startSecureSession();
    $submitted = is_array($source) && isset($source['csrf_token']) ? (string) $source['csrf_token'] : '';
    $expected = isset($_SESSION['csrf_token']) ? (string) $_SESSION['csrf_token'] : '';
    if ($expected === '' || $submitted === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        exit('Invalid or missing CSRF token.');
    }
}

// AUTHENTICATION ("who is this user"). Week 8 login checks in order:
//   1. prepared SELECT by username (trimmed, lowercased)
//   2. account must be Active
//   3. password_verify against the stored password_hash (never plaintext,
//      PHP manages the salt, password never goes into SQL)
//   4. one generic failure message so we do not reveal which accounts exist
function authenticateUser($pdo, $username, $password)
{
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([strtolower(trim((string) $username))]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'Active' || !password_verify((string) $password, $user['password_hash'])) {
        throw new InvalidArgumentException('Invalid username or password.');
    }
    return $user;
}

// FRESH SESSION after a successful login.
// session_regenerate_id(true) = session fixation control.
// Then store a minimal trusted identity (id, name, role, renter id,
// last_activity), not the whole user row.
function establishSession($user)
{
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['display_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['renter_id'] = $user['renter_id'] !== null ? (int) $user['renter_id'] : null;
    $_SESSION['last_activity'] = time();
    csrfToken();
}

// LOGOUT = complete cleanup, all three steps:
//   1. clear $_SESSION   2. expire the cookie   3. session_destroy()
// Destroying only the server session is incomplete if the browser still
// holds the cookie.
function logoutSession()
{
    startSecureSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

// SESSION GUARD (check session). Every protected page calls this before any
// HTML output. Four checks:
//   1. no user_id in session        -> redirect to login
//   2. idle > 1200 s (20 minutes)    -> logout, login.php?expired=1
//   3. reload user from DB; missing or Inactive -> logout, login.php?inactive=1
//   4. refresh last_activity and return the fresh user row
// Role is re-read from the database on every request, never trusted from
// the browser.
function requireLogin($pdo)
{
    startSecureSession();

    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login.php', true, 302);
        exit;
    }

    $idleLimit = 1200; // 20 minutes
    $last = isset($_SESSION['last_activity']) ? (int) $_SESSION['last_activity'] : 0;
    if ($last > 0 && (time() - $last) > $idleLimit) {
        logoutSession();
        header('Location: ' . BASE_URL . '/login.php?expired=1', true, 302);
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'Active') {
        logoutSession();
        header('Location: ' . BASE_URL . '/login.php?inactive=1', true, 302);
        exit;
    }

    $_SESSION['last_activity'] = time();
    $_SESSION['display_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['renter_id'] = $user['renter_id'] !== null ? (int) $user['renter_id'] : null;
    csrfToken();

    return $user;
}

// AUTHORIZATION ("may this user perform this action"). Authenticate first,
// then authorize. Two roles: Admin and Renter. Admin-only pages call
// requireRole($user, ['Admin']); any other role lands on unauthorized.php.
// The check is on the page itself: hiding a nav link is not a security boundary.
function requireRole($user, $allowedRoles)
{
    if (!in_array($user['role'], $allowedRoles, true)) {
        header('Location: ' . BASE_URL . '/unauthorized.php', true, 302);
        exit;
    }
}

function isAdmin($user)
{
    return $user['role'] === 'Admin';
}

// OWNERSHIP CHECK helper. Role alone is not enough for record-level access.
// Shared pages (maintenance, payments) add "AND renter_id = ?" to the SQL
// with this value so a renter only ever sees their own records.
// Returns null for admins (no filter).
function sessionRenterId($user)
{
    return $user['renter_id'] !== null ? (int) $user['renter_id'] : null;
}
