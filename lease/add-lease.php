<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'New Lease';
$activePage = 'leases';
$error = '';

// Renters without an active lease, and units that are not occupied.
$renters = $pdo->query(
    "SELECT renter_id, first_name || ' ' || last_name AS name, status FROM renters
     WHERE renter_id NOT IN (SELECT renter_id FROM leases WHERE status = 'Active')
     ORDER BY last_name, first_name"
)->fetchAll();
$units = $pdo->query(
    "SELECT u.unit_id, u.unit_number, u.price, p.property_name
     FROM units u JOIN properties p ON p.property_id = u.property_id
     WHERE u.status <> 'Occupied'
       AND u.unit_id NOT IN (SELECT unit_id FROM leases WHERE status = 'Active')
     ORDER BY p.property_name, u.unit_number"
)->fetchAll();

$form = [
    'renter_id' => cleanId($_POST['renter_id'] ?? 0),
    'unit_id' => cleanId($_POST['unit_id'] ?? 0),
    'start_date' => cleanDate($_POST['start_date'] ?? ''),
    'end_date' => cleanDate($_POST['end_date'] ?? ''),
    'monthly_rent' => $_POST['monthly_rent'] ?? '',
    'deposit' => $_POST['deposit'] ?? '',
    'status' => cleanChoice($_POST['status'] ?? '', ['Pending', 'Active'], 'Active'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $rent = cleanMoney($form['monthly_rent']);
    $deposit = cleanMoney($form['deposit'] === '' ? 0 : $form['deposit']);
    $renterIds = array_map('intval', array_column($renters, 'renter_id'));
    $unitIds = array_map('intval', array_column($units, 'unit_id'));

    if (!in_array($form['renter_id'], $renterIds, true)) {
        $error = 'Choose a renter without an active lease.';
    } elseif (!in_array($form['unit_id'], $unitIds, true)) {
        $error = 'Choose an available unit.';
    } elseif ($form['start_date'] === '' || $form['end_date'] === '' || $form['start_date'] >= $form['end_date']) {
        $error = 'Enter a valid start and end date (start must be before end).';
    } elseif ($rent === null || $rent <= 0) {
        $error = 'Enter a valid monthly rent.';
    } elseif ($deposit === null) {
        $error = 'Enter a valid deposit amount.';
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO leases(unit_id, renter_id, start_date, end_date, monthly_rent, deposit, status) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$form['unit_id'], $form['renter_id'], $form['start_date'], $form['end_date'], $rent, $deposit, $form['status']]);
            if ($form['status'] === 'Active') {
                $pdo->prepare("UPDATE units SET status = 'Occupied' WHERE unit_id = ?")->execute([$form['unit_id']]);
                $pdo->prepare("UPDATE renters SET status = 'Active' WHERE renter_id = ?")->execute([$form['renter_id']]);
            }
            $pdo->commit();
            header('Location: ' . BASE_URL . '/lease/leases.php?saved=1', true, 303);
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $error = 'Unable to save the lease right now.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/lease/leases.php" class="back" aria-label="Back to leases"><i class="fa-solid fa-arrow-left"></i></a> New Lease</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/lease/add-lease.php" method="post">
        <?= csrfField() ?>
        <div class="form-grid">
          <div class="field">
            <label for="renter_id">Renter *</label>
            <select id="renter_id" name="renter_id" required>
              <option value="">Select renter...</option>
              <?php foreach ($renters as $renter) { ?>
                <option value="<?= (int) $renter['renter_id'] ?>"<?= $form['renter_id'] === (int) $renter['renter_id'] ? ' selected' : '' ?>><?= escapeHtml($renter['name'] . ' (' . $renter['status'] . ')') ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field">
            <label for="unit_id">Unit *</label>
            <select id="unit_id" name="unit_id" required>
              <option value="">Select unit...</option>
              <?php foreach ($units as $unit) { ?>
                <option value="<?= (int) $unit['unit_id'] ?>"<?= $form['unit_id'] === (int) $unit['unit_id'] ? ' selected' : '' ?>><?= escapeHtml($unit['property_name'] . ' #' . $unit['unit_number'] . ' ($' . number_format((float) $unit['price']) . '/mo)') ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field"><label for="start_date">Start Date *</label><input type="date" id="start_date" name="start_date" value="<?= escapeHtml($form['start_date']) ?>" required></div>
          <div class="field"><label for="end_date">End Date *</label><input type="date" id="end_date" name="end_date" value="<?= escapeHtml($form['end_date']) ?>" required></div>
          <div class="field"><label for="monthly_rent">Monthly Rent *</label><input type="number" id="monthly_rent" name="monthly_rent" min="0" step="0.01" value="<?= escapeHtml($form['monthly_rent']) ?>" required></div>
          <div class="field"><label for="deposit">Deposit</label><input type="number" id="deposit" name="deposit" min="0" step="0.01" value="<?= escapeHtml($form['deposit']) ?>"></div>
          <div class="field">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
              <?php foreach (['Pending', 'Active'] as $statusOption) { ?>
                <option value="<?= $statusOption ?>"<?= $form['status'] === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
              <?php } ?>
            </select>
          </div>
        </div>
        <div class="form-buttons">
          <a href="<?= BASE_URL ?>/lease/leases.php" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save Lease</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
