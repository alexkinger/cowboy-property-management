<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Edit User';
$activePage = 'users';
$error = '';

function countActiveAdmins($pdo)
{
    return (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Admin' AND status = 'Active'")->fetchColumn();
}

$userId = cleanId($_GET['user_id'] ?? ($_POST['user_id'] ?? 0));
$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$account = $stmt->fetch();

if (!$account) {
    http_response_code(404);
    exit('User not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $form = [
        'full_name' => cleanText($_POST['full_name'] ?? '', 120),
        'email' => strtolower(cleanText($_POST['email'] ?? '', 254)),
        'role' => cleanChoice($_POST['role'] ?? '', ['Admin', 'Renter'], ''),
        'status' => cleanChoice($_POST['status'] ?? '', ['Active', 'Inactive'], ''),
    ];
    $newPassword = (string) ($_POST['new_password'] ?? '');

    $isLastAdmin = $account['role'] === 'Admin' && $account['status'] === 'Active' && countActiveAdmins($pdo) <= 1;
    $demotesLastAdmin = $isLastAdmin && ($form['role'] !== 'Admin' || $form['status'] !== 'Active');

    if ($form['full_name'] === '') {
        $error = 'Full name is required.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'A valid email address is required.';
    } elseif ($form['role'] === '' || $form['status'] === '') {
        $error = 'Choose a valid role and status.';
    } elseif ($demotesLastAdmin) {
        $error = 'Cannot demote or deactivate the last active admin.';
    } elseif ($newPassword !== '' && ($msg = validatePasswordStrength($newPassword))) {
        $error = $msg;
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?');
        $stmt->execute([$form['email'], $userId]);
        if ((int) $stmt->fetchColumn() > 0) {
            $error = 'Another user already uses that email.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, role = ?, status = ? WHERE user_id = ?');
            $stmt->execute([$form['full_name'], $form['email'], $form['role'], $form['status'], $userId]);
            if ($newPassword !== '') {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
                $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
            }
            header('Location: ' . BASE_URL . '/user/users.php?saved=1', true, 303);
            exit;
        }
    }
    $account = array_merge($account, [
        'full_name' => $form['full_name'],
        'email' => $form['email'],
        'role' => $form['role'] ?: $account['role'],
        'status' => $form['status'] ?: $account['status'],
    ]);
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/user/users.php" class="back" aria-label="Back to users"><i class="fa-solid fa-arrow-left"></i></a> Edit User: <?= escapeHtml($account['username']) ?></h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/user/edit-user.php?user_id=<?= $userId ?>" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="user_id" value="<?= $userId ?>">
        <div class="form-grid">
          <div class="field"><label>Username</label><input type="text" value="<?= escapeHtml($account['username']) ?>" disabled></div>
          <div class="field"><label for="full_name">Full Name *</label><input type="text" id="full_name" name="full_name" maxlength="120" value="<?= escapeHtml($account['full_name']) ?>" required></div>
          <div class="field"><label for="email">Email *</label><input type="email" id="email" name="email" maxlength="254" value="<?= escapeHtml($account['email']) ?>" required></div>
          <div class="field">
            <label for="role">Role *</label>
            <select id="role" name="role" required>
              <?php foreach (['Admin', 'Renter'] as $roleOption) { ?>
                <option value="<?= $roleOption ?>"<?= $account['role'] === $roleOption ? ' selected' : '' ?>><?= $roleOption ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
              <?php foreach (['Active', 'Inactive'] as $statusOption) { ?>
                <option value="<?= $statusOption ?>"<?= $account['status'] === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field"><label for="new_password">Reset Password (optional, min 8 chars)</label><input type="password" id="new_password" name="new_password" placeholder="Leave blank to keep current"></div>
        </div>
        <div class="form-buttons">
          <a href="<?= BASE_URL ?>/user/users.php" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save User</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
