<?php
require_once __DIR__ . '/security/auth.php';

logoutSession();
header('Location: ' . BASE_URL . '/login.php?logged_out=1', true, 302);
exit;
