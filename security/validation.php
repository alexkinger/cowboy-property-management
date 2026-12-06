<?php
/**
 * DEFENSE IN DEPTH: server-side validation and output encoding.
 * Shared output-escaping and input-sanitization helpers.
 * All user input is read through these before it reaches SQL (via prepared
 * statements) and all output is escaped before it reaches HTML.
 *   - prepared statements protect the database boundary
 *   - escapeHtml (htmlspecialchars, ENT_QUOTES) protects the HTML boundary
 *   - cleanText / cleanId / cleanMoney / cleanDate / cleanChoice validate
 *     every field on the server before any SQL runs
 */

// BASE_URL = web path of the project root ('' under `php -S`, '/folder' under XAMPP).
if (!defined('BASE_URL')) {
    $docRoot  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $projRoot = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    define('BASE_URL', ($docRoot !== '' && strpos($projRoot, $docRoot) === 0)
        ? substr($projRoot, strlen($docRoot))
        : '');
}

function escapeHtml($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Trimmed plain text, capped at a max length. */
function cleanText($value, $maxLength = 255)
{
    $text = trim((string) $value);
    return mb_substr($text, 0, $maxLength);
}

/** Positive integer from user input, or 0 when invalid. */
function cleanId($value)
{
    return max(0, (int) $value);
}

/**
 * Non-negative money amount, or null when invalid.
 * Rejects non-finite values (is_numeric accepts "1e999", which casts to INF)
 * and anything above a sane ceiling.
 */
function cleanMoney($value, $max = 1000000)
{
    if (!is_numeric($value)) {
        return null;
    }
    $amount = (float) $value;
    if (!is_finite($amount) || $amount < 0 || $amount > $max) {
        return null;
    }
    return round($amount, 2);
}

/** Non-negative finite number (e.g. bathrooms), or null when invalid. */
function cleanNumber($value, $max = 1000)
{
    if (!is_numeric($value)) {
        return null;
    }
    $number = (float) $value;
    if (!is_finite($number) || $number < 0 || $number > $max) {
        return null;
    }
    return $number;
}

/** YYYY-MM-DD date string, or '' when invalid. */
function cleanDate($value)
{
    $value = trim((string) $value);
    $dt = DateTime::createFromFormat('Y-m-d', $value);
    return ($dt && $dt->format('Y-m-d') === $value) ? $value : '';
}

/** YYYY-MM period string, or '' when invalid. */
function cleanPeriod($value)
{
    $value = trim((string) $value);
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) ? $value : '';
}

/** Returns $value when it is in the allowed list, otherwise $default. */
function cleanChoice($value, array $allowed, $default = '')
{
    $value = trim((string) $value);
    return in_array($value, $allowed, true) ? $value : $default;
}

function validatePasswordStrength($password)
{
    if (strlen((string) $password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    return '';
}

function validateUsername($username)
{
    if (!preg_match('/^[a-z0-9_.-]{3,30}$/', (string) $username)) {
        return 'Username must be 3-30 characters: lowercase letters, numbers, dot, dash, underscore.';
    }
    return '';
}

// Email endings (top-level domains) the app accepts. To allow another one, add it here.
if (!defined('ALLOWED_EMAIL_TLDS')) {
    define('ALLOWED_EMAIL_TLDS', ['com', 'net', 'org', 'edu', 'gov', 'mil', 'info', 'biz', 'us', 'ca', 'uk']);
}

/**
 * Returns '' when the email is acceptable, otherwise an error message.
 * 1. Length limit (254) and PHP's own syntax check (one @, no spaces, no double dots).
 * 2. Every part of the domain is letters/digits/hyphens, with no hyphen at either end.
 * 3. The ending (.com, .net, ...) is on the ALLOWED_EMAIL_TLDS list.
 * This checks the address is well formed; only a confirmation email can prove it is real.
 */
function validateEmail($email)
{
    $message = 'Enter a valid email address that ends in a common domain such as .com, .net, .org or .edu.';
    $email = (string) $email;
    if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $message;
    }
    $labels = explode('.', strtolower(substr($email, strrpos($email, '@') + 1)));
    if (count($labels) < 2) {
        return $message;
    }
    foreach ($labels as $label) {
        if (!preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $label)) {
            return $message;
        }
    }
    return in_array(end($labels), ALLOWED_EMAIL_TLDS, true) ? '' : $message;
}
