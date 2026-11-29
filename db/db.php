<?php
// Shared PDO connection for the Cowboy Property Management database (SQLite).
function openDatabase($path = null)
{
    if ($path === null) {
        $path = __DIR__ . '/cowboy.db';
    }
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}
