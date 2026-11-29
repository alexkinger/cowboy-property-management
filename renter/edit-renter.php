<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Edit Renter';
$activePage = 'renters';
$error = '';

$renterId = cleanId($_GET['renter_id'] ?? ($_POST['renter_id'] ?? 0));
$stmt = $pdo->prepare('SELECT * FROM renters WHERE renter_id = ?');
$stmt->execute([$renterId]);
$renter = $stmt->fetch();

if (!$renter) {
    http_response_code(404);
    exit('Renter not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $form = [
        'first_name' => cleanText($_POST['first_name'] ?? '', 60),
        'last_name' => cleanText($_POST['last_name'] ?? '', 60),
        'email' => strtolower(cleanText($_POST['email'] ?? '', 254)),
        'phone' => cleanText($_POST['phone'] ?? '', 20),
        'status' => cleanChoice($_POST['status'] ?? '', ['Prospect', 'Active', 'Former'], ''),
    ];

    if ($form['first_name'] === '' || $form['last_name'] === '') {
        $error = 'First and last name are required.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'A valid email address is required.';
    } elseif ($form['status'] === '') {
        $error = 'Choose a valid status.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM renters WHERE email = ? AND renter_id <> ?');
        $stmt->execute([$form['email'], $renterId]);
        if ((int) $stmt->fetchColumn() > 0) {
            $error = 'Another renter already uses that email.';
        } else {
            $stmt = $pdo->prepare('UPDATE renters SET first_name = ?, last_name = ?, email = ?, phone = ?, status = ? WHERE renter_id = ?');
            $stmt->execute([$form['first_name'], $form['last_name'], $form['email'], $form['phone'], $form['status'], $renterId]);
            header('Location: ' . BASE_URL . '/renter/renters.php?saved=1', true, 303);
            exit;
        }
    }
    $renter = array_merge($renter, $form);
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/renter/renters.php" class="back" aria-label="Back to renters"><i class="fa-solid fa-arrow-left"></i></a> Edit Renter</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/renter/edit-renter.php?renter_id=<?= $renterId ?>" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="renter_id" value="<?= $renterId ?>">
        <div class="form-grid">
          <div class="field"><label for="first_name">First Name *</label><input type="text" id="first_name" name="first_name" maxlength="60" value="<?= escapeHtml($renter['first_name']) ?>" required></div>
          <div class="field"><label for="last_name">Last Name *</label><input type="text" id="last_name" name="last_name" maxlength="60" value="<?= escapeHtml($renter['last_name']) ?>" required></div>
          <div class="field"><label for="email">Email *</label><input type="email" id="email" name="email" maxlength="254" value="<?= escapeHtml($renter['email']) ?>" required></div>
          <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" maxlength="20" value="<?= escapeHtml($renter['phone'] ?? '') ?>"></div>
          <div class="field">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
              <?php foreach (['Prospect', 'Active', 'Former'] as $statusOption) { ?>
                <option value="<?= $statusOption ?>"<?= $renter['status'] === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
              <?php } ?>
            </select>
          </div>
        </div>
        <div class="form-buttons">
          <a href="<?= BASE_URL ?>/renter/renters.php" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save Renter</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
