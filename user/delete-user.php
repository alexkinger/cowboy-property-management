<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Delete User';
$activePage = 'users';
$error = '';

$userId = cleanId($_GET['user_id'] ?? ($_POST['user_id'] ?? 0));
$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$account = $stmt->fetch();

if (!$account) {
    http_response_code(404);
    exit('User not found.');
}

$activeAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Admin' AND status = 'Active'")->fetchColumn();
$isSelf = (int) $account['user_id'] === (int) $user['user_id'];
$isLastAdmin = $account['role'] === 'Admin' && $account['status'] === 'Active' && $activeAdmins <= 1;
$blocked = $isSelf || $isLastAdmin;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    if ($isSelf) {
        $error = 'You cannot delete your own account while logged in.';
    } elseif ($isLastAdmin) {
        $error = 'Cannot delete the last active admin.';
    } else {
        $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$userId]);
        header('Location: ' . BASE_URL . '/user/users.php?deleted=1', true, 303);
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/user/users.php" class="back" aria-label="Back to users"><i class="fa-solid fa-arrow-left"></i></a> Delete User</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <div class="form-card">
        <?php if ($isSelf) { ?>
          <div class="alert alert-warning">This is your own account. You cannot delete it while logged in.</div>
        <?php } elseif ($isLastAdmin) { ?>
          <div class="alert alert-warning">This is the last active admin account and cannot be deleted.</div>
        <?php } else { ?>
          <p>Are you sure you want to delete the login account below? The linked renter record (if any) is kept. This cannot be undone.</p>
        <?php } ?>

        <dl class="detail-list">
          <dt>Username</dt>
          <dd><?= escapeHtml($account['username']) ?></dd>

          <dt>Full Name</dt>
          <dd><?= escapeHtml($account['full_name']) ?></dd>

          <dt>Role</dt>
          <dd><?= escapeHtml($account['role']) ?></dd>

          <dt>Status</dt>
          <dd><?= escapeHtml($account['status']) ?></dd>
        </dl>

        <form action="<?= BASE_URL ?>/user/delete-user.php?user_id=<?= $userId ?>" method="post">
          <?= csrfField() ?>
          <input type="hidden" name="user_id" value="<?= $userId ?>">
          <div class="form-buttons">
            <a href="<?= BASE_URL ?>/user/users.php" class="btn btn-secondary">Cancel</a>
            <?php if (!$blocked) { ?>
              <button type="submit" class="btn btn-danger">Yes, delete user</button>
            <?php } ?>
          </div>
        </form>
      </div>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
