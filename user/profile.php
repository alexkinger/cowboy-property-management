<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
// Any logged-in user: view/update own info and change password.

$pageTitle = 'My Profile';
$activePage = 'profile';
$error = '';
$message = '';

$renter = null;
if ($user['renter_id'] !== null) {
    $stmt = $pdo->prepare('SELECT * FROM renters WHERE renter_id = ?');
    $stmt->execute([(int) $user['renter_id']]);
    $renter = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $fullName = cleanText($_POST['full_name'] ?? '', 120);
        $email = strtolower(cleanText($_POST['email'] ?? '', 254));
        $phone = cleanText($_POST['phone'] ?? '', 20);

        if ($fullName === '') {
            $error = 'Full name is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'A valid email address is required.';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?');
            $stmt->execute([$email, (int) $user['user_id']]);
            if ((int) $stmt->fetchColumn() > 0) {
                $error = 'Another account already uses that email.';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ? WHERE user_id = ?');
                $stmt->execute([$fullName, $email, (int) $user['user_id']]);
                if ($renter) {
                    // Keep the renter record in sync with the login profile.
                    $parts = explode(' ', $fullName, 2);
                    $stmt = $pdo->prepare('UPDATE renters SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE renter_id = ?');
                    $stmt->execute([$parts[0], $parts[1] ?? '', $email, $phone, (int) $renter['renter_id']]);
                }
                $message = 'Profile updated.';
                $user = requireLogin($pdo);
                if ($renter) {
                    $stmt = $pdo->prepare('SELECT * FROM renters WHERE renter_id = ?');
                    $stmt->execute([(int) $renter['renter_id']]);
                    $renter = $stmt->fetch();
                }
            }
        }
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, $user['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif ($msg = validatePasswordStrength($new)) {
            $error = $msg;
        } elseif ($new !== $confirm) {
            $error = 'New password and confirmation do not match.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['user_id']]);
            $message = 'Password changed.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><i class="fa-regular fa-user"></i> My Profile</h1>
      </div>

      <?php if ($message) { ?><div class="alert alert-success"><?= escapeHtml($message) ?></div><?php } ?>
      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/user/profile.php" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="profile">
        <h2 class="panel-title">Personal Information</h2>
        <div class="form-grid">
          <div class="field"><label>Username</label><input type="text" value="<?= escapeHtml($user['username']) ?>" disabled></div>
          <div class="field"><label>Role</label><input type="text" value="<?= escapeHtml($user['role']) ?>" disabled></div>
          <div class="field"><label for="full_name">Full Name *</label><input type="text" id="full_name" name="full_name" maxlength="120" value="<?= escapeHtml($user['full_name']) ?>" required></div>
          <div class="field"><label for="email">Email *</label><input type="email" id="email" name="email" maxlength="254" value="<?= escapeHtml($user['email']) ?>" required></div>
          <?php if ($renter) { ?>
            <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" maxlength="20" value="<?= escapeHtml($renter['phone'] ?? '') ?>"></div>
          <?php } ?>
        </div>
        <div class="form-buttons">
          <button type="submit" class="btn btn-primary">Save Profile</button>
        </div>
      </form>

      <form class="form-card" action="<?= BASE_URL ?>/user/profile.php" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="password">
        <h2 class="panel-title">Change Password</h2>
        <div class="form-grid">
          <div class="field"><label for="current_password">Current Password *</label><input type="password" id="current_password" name="current_password" required></div>
          <div class="field"><label for="new_password">New Password * (min 8 chars)</label><input type="password" id="new_password" name="new_password" required></div>
          <div class="field"><label for="confirm_password">Confirm New Password *</label><input type="password" id="confirm_password" name="confirm_password" required></div>
        </div>
        <div class="form-buttons">
          <button type="submit" class="btn btn-primary">Change Password</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
