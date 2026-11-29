<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../db/queries.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
// Renters pay on their own lease; admins can record a payment on any active lease.

$pageTitle = isAdmin($user) ? 'Record Payment' : 'Make a Payment';
$activePage = 'payments';
$error = '';

// Work out which lease this payment is for.
if (isAdmin($user)) {
    $adminLeases = $pdo->query(
        "SELECT l.lease_id, l.monthly_rent,
                r.first_name || ' ' || r.last_name AS renter_name,
                u.unit_number, p.property_name
         FROM leases l
         JOIN renters r ON r.renter_id = l.renter_id
         JOIN units u ON u.unit_id = l.unit_id
         JOIN properties p ON p.property_id = u.property_id
         WHERE l.status = 'Active'
         ORDER BY p.property_name, u.unit_number"
    )->fetchAll();
    $leaseId = cleanId($_POST['lease_id'] ?? ($_GET['lease_id'] ?? 0));
    $lease = null;
    foreach ($adminLeases as $row) {
        if ((int) $row['lease_id'] === $leaseId) {
            $stmt = $pdo->prepare('SELECT * FROM leases WHERE lease_id = ?');
            $stmt->execute([$leaseId]);
            $lease = array_merge($stmt->fetch(), $row);
            break;
        }
    }
} else {
    $renterId = sessionRenterId($user);
    $lease = $renterId ? getActiveLeaseForRenter($pdo, $renterId) : null;
    $leaseId = $lease ? (int) $lease['lease_id'] : 0;
    if (!$lease) {
        require_once __DIR__ . '/../includes/header.php';
        require_once __DIR__ . '/../includes/nav.php';
        echo '<main class="content"><div class="alert alert-warning">No active lease is linked to your account. Contact the office.</div></main>';
        require_once __DIR__ . '/../includes/footer.php';
        exit;
    }
}

$unpaid = $lease ? getUnpaidPeriods($pdo, $lease) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $period = cleanPeriod($_POST['period'] ?? '');
    $amount = cleanMoney($_POST['amount'] ?? '');
    $method = cleanChoice($_POST['method'] ?? '', ['Online', 'Check', 'Cash'], '');

    if (!$lease) {
        $error = 'Choose a lease first.';
    } elseif (!in_array($period, $unpaid, true)) {
        $error = 'Choose an unpaid rent month for this lease.';
    } elseif ($amount === null || abs($amount - (float) $lease['monthly_rent']) > 0.009) {
        $error = 'Payment amount must equal the monthly rent ($' . number_format((float) $lease['monthly_rent'], 2) . ').';
    } elseif ($method === '') {
        $error = 'Choose a payment method.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO payments(lease_id, period, payment_date, amount, method, recorded_by) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$leaseId, $period, date('Y-m-d'), $amount, $method, (int) $user['user_id']]);
        header('Location: ' . BASE_URL . '/payment/payments.php?paid=1', true, 303);
        exit;
    }
    $unpaid = getUnpaidPeriods($pdo, $lease); // refresh after failed attempt
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/payment/payments.php" class="back" aria-label="Back to payments"><i class="fa-solid fa-arrow-left"></i></a> <?= escapeHtml($pageTitle) ?></h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

<?php if (isAdmin($user) && !$lease) { ?>
      <form class="form-card" method="get" action="<?= BASE_URL ?>/payment/make-payment.php">
        <div class="form-grid">
          <div class="field full">
            <label for="lease_id">Active Lease *</label>
            <select id="lease_id" name="lease_id" required onchange="this.form.submit()">
              <option value="">Select a lease...</option>
              <?php foreach ($adminLeases as $row) { ?>
                <option value="<?= (int) $row['lease_id'] ?>"><?= escapeHtml($row['renter_name'] . ' - ' . $row['property_name'] . ' #' . $row['unit_number'] . ' ($' . number_format((float) $row['monthly_rent']) . '/mo)') ?></option>
              <?php } ?>
            </select>
          </div>
        </div>
      </form>
<?php } else { ?>

      <?php if (!$unpaid) { ?>
        <div class="alert alert-info">
          This lease is paid current through <?= escapeHtml(currentPeriod()) ?>. No payment is due.
        </div>
        <a href="<?= BASE_URL ?>/payment/payments.php" class="btn btn-secondary">Back to payments</a>
      <?php } else { ?>
        <form class="form-card" action="<?= BASE_URL ?>/payment/make-payment.php" method="post">
          <?= csrfField() ?>
          <input type="hidden" name="lease_id" value="<?= $leaseId ?>">
          <div class="form-grid">
            <?php if (isAdmin($user)) { ?>
              <div class="field full"><label>Lease</label><input type="text" value="<?= escapeHtml($lease['renter_name'] . ' - ' . $lease['property_name'] . ' #' . $lease['unit_number']) ?>" disabled></div>
            <?php } ?>
            <div class="field">
              <label for="period">Rent Month *</label>
              <select id="period" name="period" required>
                <?php foreach ($unpaid as $unpaidPeriod) { ?>
                  <option value="<?= escapeHtml($unpaidPeriod) ?>"><?= escapeHtml($unpaidPeriod) ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="field"><label for="amount">Amount *</label><input type="number" id="amount" name="amount" step="0.01" value="<?= escapeHtml($lease['monthly_rent']) ?>" required></div>
            <div class="field">
              <label for="method">Method *</label>
              <select id="method" name="method" required>
                <?php foreach (['Online', 'Check', 'Cash'] as $methodOption) { ?>
                  <option value="<?= $methodOption ?>"><?= $methodOption ?></option>
                <?php } ?>
              </select>
            </div>
          </div>
          <div class="form-buttons">
            <a href="<?= BASE_URL ?>/payment/payments.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Submit Payment</button>
          </div>
        </form>
      <?php } ?>
<?php } ?>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
