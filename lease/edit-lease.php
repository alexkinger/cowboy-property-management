<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Edit Lease';
$activePage = 'leases';
$error = '';

$leaseId = cleanId($_GET['lease_id'] ?? ($_POST['lease_id'] ?? 0));
$stmt = $pdo->prepare(
    "SELECT l.*, r.first_name || ' ' || r.last_name AS renter_name,
            u.unit_number, p.property_name
     FROM leases l
     JOIN renters r ON r.renter_id = l.renter_id
     JOIN units u ON u.unit_id = l.unit_id
     JOIN properties p ON p.property_id = u.property_id
     WHERE l.lease_id = ?"
);
$stmt->execute([$leaseId]);
$lease = $stmt->fetch();

if (!$lease) {
    http_response_code(404);
    exit('Lease not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $form = [
        'start_date' => cleanDate($_POST['start_date'] ?? ''),
        'end_date' => cleanDate($_POST['end_date'] ?? ''),
        'monthly_rent' => cleanMoney($_POST['monthly_rent'] ?? ''),
        'deposit' => cleanMoney($_POST['deposit'] ?? 0),
        'status' => cleanChoice($_POST['status'] ?? '', ['Pending', 'Active', 'Ended'], ''),
    ];

    if ($form['start_date'] === '' || $form['end_date'] === '' || $form['start_date'] >= $form['end_date']) {
        $error = 'Enter a valid start and end date (start must be before end).';
    } elseif ($form['monthly_rent'] === null || $form['monthly_rent'] <= 0) {
        $error = 'Enter a valid monthly rent.';
    } elseif ($form['deposit'] === null) {
        $error = 'Enter a valid deposit amount.';
    } elseif ($form['status'] === '') {
        $error = 'Choose a valid status.';
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE leases SET start_date = ?, end_date = ?, monthly_rent = ?, deposit = ?, status = ? WHERE lease_id = ?');
            $stmt->execute([$form['start_date'], $form['end_date'], $form['monthly_rent'], $form['deposit'], $form['status'], $leaseId]);

            // Keep the unit status in sync with the lease status.
            if ($form['status'] === 'Active') {
                $pdo->prepare("UPDATE units SET status = 'Occupied' WHERE unit_id = ?")->execute([(int) $lease['unit_id']]);
            } elseif ($lease['status'] === 'Active' && $form['status'] === 'Ended') {
                $pdo->prepare("UPDATE units SET status = 'Vacant' WHERE unit_id = ?")->execute([(int) $lease['unit_id']]);
                $pdo->prepare("UPDATE renters SET status = 'Former' WHERE renter_id = ? AND renter_id NOT IN (SELECT renter_id FROM leases WHERE status = 'Active' AND lease_id <> ?)")->execute([(int) $lease['renter_id'], $leaseId]);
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
    $lease = array_merge($lease, [
        'start_date' => $form['start_date'] ?: $lease['start_date'],
        'end_date' => $form['end_date'] ?: $lease['end_date'],
        'monthly_rent' => $_POST['monthly_rent'] ?? $lease['monthly_rent'],
        'deposit' => $_POST['deposit'] ?? $lease['deposit'],
        'status' => $form['status'] ?: $lease['status'],
    ]);
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/lease/leases.php" class="back" aria-label="Back to leases"><i class="fa-solid fa-arrow-left"></i></a> Edit Lease</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/lease/edit-lease.php?lease_id=<?= $leaseId ?>" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="lease_id" value="<?= $leaseId ?>">
        <div class="form-grid">
          <div class="field"><label>Renter</label><input type="text" value="<?= escapeHtml($lease['renter_name']) ?>" disabled></div>
          <div class="field"><label>Unit</label><input type="text" value="<?= escapeHtml($lease['property_name'] . ' #' . $lease['unit_number']) ?>" disabled></div>
          <div class="field"><label for="start_date">Start Date *</label><input type="date" id="start_date" name="start_date" value="<?= escapeHtml($lease['start_date']) ?>" required></div>
          <div class="field"><label for="end_date">End Date *</label><input type="date" id="end_date" name="end_date" value="<?= escapeHtml($lease['end_date']) ?>" required></div>
          <div class="field"><label for="monthly_rent">Monthly Rent *</label><input type="number" id="monthly_rent" name="monthly_rent" min="0" step="0.01" value="<?= escapeHtml($lease['monthly_rent']) ?>" required></div>
          <div class="field"><label for="deposit">Deposit</label><input type="number" id="deposit" name="deposit" min="0" step="0.01" value="<?= escapeHtml($lease['deposit']) ?>"></div>
          <div class="field">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
              <?php foreach (['Pending', 'Active', 'Ended'] as $statusOption) { ?>
                <option value="<?= $statusOption ?>"<?= $lease['status'] === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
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
