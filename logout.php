<?php
require_once __DIR__ . '/security/auth.php';

// LOGOUT. logoutSession() clears $_SESSION, expires the cookie, and calls
// session_destroy(). After this the old session id is dead.
logoutSession();
header('Location: ' . BASE_URL . '/login.php?logged_out=1', true, 302);
exit;
