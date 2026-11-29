<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Add User';
$activePage = 'users';
$error = '';

// Renters that do not have a login yet (for linking Renter accounts).
$unlinkedRenters = $pdo->query(
    "SELECT renter_id, first_name || ' ' || last_name AS name FROM renters
     WHERE renter_id NOT IN (SELECT renter_id FROM users WHERE renter_id IS NOT NULL)
     ORDER BY last_name, first_name"
)->fetchAll();

$form = [
    'username' => strtolower(cleanText($_POST['username'] ?? '', 30)),
    'full_name' => cleanText($_POST['full_name'] ?? '', 120),
    'email' => strtolower(cleanText($_POST['email'] ?? '', 254)),
    'role' => cleanChoice($_POST['role'] ?? '', ['Admin', 'Renter'], 'Renter'),
    'renter_id' => cleanId($_POST['renter_id'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $renterIds = array_map('intval', array_column($unlinkedRenters, 'renter_id'));

    if ($msg = validateUsername($form['username'])) {
        $error = $msg;
    } elseif ($form['full_name'] === '') {
        $error = 'Full name is required.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'A valid email address is required.';
    } elseif ($msg = validatePasswordStrength($password)) {
        $error = $msg;
    } elseif ($password !== $confirm) {
        $error = 'Password and confirmation do not match.';
    } elseif ($form['role'] === 'Renter' && !in_array($form['renter_id'], $renterIds, true)) {
        $error = 'Renter accounts must be linked to a renter record without an existing login.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$form['username'], $form['email']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $error = 'A user with that username or email already exists.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO users(username, password_hash, full_name, email, role, status, renter_id) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([
                $form['username'],
                password_hash($password, PASSWORD_DEFAULT),
                $form['full_name'],
                $form['email'],
                $form['role'],
                'Active',
                $form['role'] === 'Renter' ? $form['renter_id'] : null,
            ]);
            header('Location: ' . BASE_URL . '/user/users.php?saved=1', true, 303);
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/user/users.php" class="back" aria-label="Back to users"><i class="fa-solid fa-arrow-left"></i></a> Add User</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/user/add-user.php" method="post">
        <?= csrfField() ?>
        <div class="form-grid">
          <div class="field"><label for="username">Username *</label><input type="text" id="username" name="username" maxlength="30" value="<?= escapeHtml($form['username']) ?>" required></div>
          <div class="field"><label for="full_name">Full Name *</label><input type="text" id="full_name" name="full_name" maxlength="120" value="<?= escapeHtml($form['full_name']) ?>" required></div>
          <div class="field"><label for="email">Email *</label><input type="email" id="email" name="email" maxlength="254" value="<?= escapeHtml($form['email']) ?>" required></div>
          <div class="field">
            <label for="role">Role *</label>
            <select id="role" name="role" required>
              <?php foreach (['Admin', 'Renter'] as $roleOption) { ?>
                <option value="<?= $roleOption ?>"<?= $form['role'] === $roleOption ? ' selected' : '' ?>><?= $roleOption ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field">
            <label for="renter_id">Linked Renter (Renter role only)</label>
            <select id="renter_id" name="renter_id">
              <option value="">None</option>
              <?php foreach ($unlinkedRenters as $renter) { ?>
                <option value="<?= (int) $renter['renter_id'] ?>"<?= $form['renter_id'] === (int) $renter['renter_id'] ? ' selected' : '' ?>><?= escapeHtml($renter['name']) ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field"><label for="password">Password * (min 8 chars)</label><input type="password" id="password" name="password" required></div>
          <div class="field"><label for="confirm_password">Confirm Password *</label><input type="password" id="confirm_password" name="confirm_password" required></div>
        </div>
        <div class="form-buttons">
          <a href="<?= BASE_URL ?>/user/users.php" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save User</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
