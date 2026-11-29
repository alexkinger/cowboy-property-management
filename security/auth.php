<?php
/**
 * Authentication, session, CSRF, and role helpers.
 * Every page (except login) starts with:
 *   $user = requireLogin($pdo);            // any logged-in user
 *   requireRole($user, ['Admin']);         // admin-only pages
 */

require_once __DIR__ . '/validation.php';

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

/** Verify username + password against the users table. Returns the user row. */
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

/** Fill the session after a successful login. */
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

/**
 * Check the session on every protected page: logged in, not idle-expired,
 * and the account still active. Returns the fresh user row.
 */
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

/** Send the user to the unauthorized page when their role is not allowed. */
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

/** renter_id the logged-in renter is allowed to see; null for admins. */
function sessionRenterId($user)
{
    return $user['renter_id'] !== null ? (int) $user['renter_id'] : null;
}
