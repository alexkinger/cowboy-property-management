<?php
/**
 * Router for PHP's built-in server. Start the site with:
 *   php -S localhost:8000 router.php
 *
 * Blocks direct URL access to the database file, SQL, and internal folders
 * (db/, security/, includes/, docs/) so they can only be reached through
 * the application code, then lets the server handle everything else.
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

// Internal folders and raw data/doc files are never served over HTTP.
if (preg_match('~^/(db|security|includes|docs|\.devcontainer|\.git)(/|$)~i', $path)
    || preg_match('~\.(db|sqlite|sql|md|txt|json|log)$~i', $path)) {
    http_response_code(404);
    exit('Not found');
}

if ($path === '/') {
    $path = '/index.php';
}

// Path traversal guard: only serve real files inside the project folder.
$base = realpath(__DIR__);
$full = realpath($base . $path);
if ($full === false || strpos($full, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($full)) {
    http_response_code(404);
    exit('Not found');
}

return false; // hand the request back to the built-in server
