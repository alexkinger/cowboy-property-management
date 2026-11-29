<?php
require_once __DIR__ . '/db/db.php';
require_once __DIR__ . '/security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);

$pageTitle = 'Not Authorized';
$activePage = '';
require __DIR__ . '/includes/header.php';
?>
  <div class="app">
<?php require __DIR__ . '/includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><i class="fa-solid fa-ban"></i> Not Authorized</h1>
      </div>
      <div class="panel">
        <p>Your account (<strong><?= escapeHtml($user['full_name']) ?></strong>, role
        <strong><?= escapeHtml($user['role']) ?></strong>) does not have permission to view that page.</p>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary">Back to Dashboard</a>
      </div>
    </main>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
