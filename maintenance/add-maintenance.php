<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../db/queries.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
// Admins can file a request for any unit; renters file for their own unit.

$pageTitle = 'New Maintenance Request';
$activePage = 'maintenance';
$error = '';

$renterLease = null;
if (!isAdmin($user)) {
    $renterId = sessionRenterId($user);
    $renterLease = $renterId ? getActiveLeaseForRenter($pdo, $renterId) : null;
    if (!$renterLease) {
        require_once __DIR__ . '/../includes/header.php';
        require_once __DIR__ . '/../includes/nav.php';
        echo '<main class="content"><div class="alert alert-warning">No active lease is linked to your account, so you cannot submit a request. Contact the office.</div></main>';
        require_once __DIR__ . '/../includes/footer.php';
        exit;
    }
}

$units = [];
if (isAdmin($user)) {
    $units = $pdo->query(
        "SELECT u.unit_id, u.unit_number, p.property_name
         FROM units u JOIN properties p ON p.property_id = u.property_id
         ORDER BY p.property_name, u.unit_number"
    )->fetchAll();
}

$form = [
    'unit_id' => cleanId($_POST['unit_id'] ?? 0),
    'issue' => cleanText($_POST['issue'] ?? '', 80),
    'description' => cleanText($_POST['description'] ?? '', 1000),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);

    if (isAdmin($user)) {
        $unitId = $form['unit_id'];
        $renterIdForRequest = null;
        $validUnit = in_array($unitId, array_map('intval', array_column($units, 'unit_id')), true);
    } else {
        $unitId = (int) $renterLease['unit_id'];
        $renterIdForRequest = sessionRenterId($user);
        $validUnit = true;
    }

    if (!$validUnit) {
        $error = 'Choose a valid unit.';
    } elseif ($form['issue'] === '') {
        $error = 'A short issue summary is required.';
    } elseif (mb_strlen($form['description']) < 10) {
        $error = 'Describe the problem using at least 10 characters.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO maintenance_requests(unit_id, renter_id, issue, description, status, submit_date)
             VALUES (?,?,?,?, 'Pending', date('now'))"
        );
        $stmt->execute([$unitId, $renterIdForRequest, $form['issue'], $form['description']]);
        header('Location: ' . BASE_URL . '/maintenance/maintenance.php?saved=1', true, 303);
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/maintenance/maintenance.php" class="back" aria-label="Back to requests"><i class="fa-solid fa-arrow-left"></i></a> New Maintenance Request</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/maintenance/add-maintenance.php" method="post">
        <?= csrfField() ?>
        <div class="form-grid">
          <?php if (isAdmin($user)) { ?>
            <div class="field">
              <label for="unit_id">Unit *</label>
              <select id="unit_id" name="unit_id" required>
                <option value="">Select unit...</option>
                <?php foreach ($units as $unit) { ?>
                  <option value="<?= (int) $unit['unit_id'] ?>"<?= $form['unit_id'] === (int) $unit['unit_id'] ? ' selected' : '' ?>><?= escapeHtml($unit['property_name'] . ' #' . $unit['unit_number']) ?></option>
                <?php } ?>
              </select>
            </div>
          <?php } else { ?>
            <div class="field">
              <label>Unit</label>
              <input type="text" value="<?= escapeHtml($renterLease['property_name'] . ' #' . $renterLease['unit_number']) ?>" disabled>
            </div>
          <?php } ?>
          <div class="field"><label for="issue">Issue *</label><input type="text" id="issue" name="issue" maxlength="80" value="<?= escapeHtml($form['issue']) ?>" placeholder="e.g. Leaking faucet" required></div>
          <div class="field full"><label for="description">Description *</label><textarea id="description" name="description" rows="4" required><?= escapeHtml($form['description']) ?></textarea></div>
        </div>
        <div class="form-buttons">
          <a href="<?= BASE_URL ?>/maintenance/maintenance.php" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Submit Request</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
