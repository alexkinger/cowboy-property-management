<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../db/queries.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
// Admins see all payments; renters see their own lease, balance, and history.

$pageTitle = isAdmin($user) ? 'Payments' : 'My Lease & Payments';
$activePage = 'payments';

if (isAdmin($user)) {
    $period = cleanPeriod($_GET['period'] ?? '');
    $sql = "SELECT pay.payment_id, pay.period, pay.payment_date, pay.amount, pay.method,
                   r.first_name || ' ' || r.last_name AS renter_name,
                   u.unit_number, p.property_name
            FROM payments pay
            JOIN leases l ON l.lease_id = pay.lease_id
            JOIN renters r ON r.renter_id = l.renter_id
            JOIN units u ON u.unit_id = l.unit_id
            JOIN properties p ON p.property_id = u.property_id";
    $args = [];
    if ($period !== '') {
        $sql .= ' WHERE pay.period = ?';
        $args[] = $period;
    }
    $sql .= ' ORDER BY pay.payment_date DESC, pay.payment_id DESC LIMIT 200';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    $payments = $stmt->fetchAll();
} else {
    $renterId = sessionRenterId($user);
    $lease = $renterId ? getActiveLeaseForRenter($pdo, $renterId) : null;
    $unpaid = $lease ? getUnpaidPeriods($pdo, $lease) : [];
    $amountOwed = $lease ? count($unpaid) * (float) $lease['monthly_rent'] : 0;

    $payments = [];
    if ($lease) {
        $stmt = $pdo->prepare('SELECT * FROM payments WHERE lease_id = ? ORDER BY period DESC');
        $stmt->execute([(int) $lease['lease_id']]);
        $payments = $stmt->fetchAll();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><i class="fa-solid fa-money-check-dollar"></i> <?= escapeHtml($pageTitle) ?></h1>
        <a href="<?= BASE_URL ?>/payment/make-payment.php" class="btn btn-primary"><?= isAdmin($user) ? '+ Record Payment' : 'Make a Payment' ?></a>
      </div>

      <?php if (!empty($_GET['paid'])) { ?><div class="alert alert-success">Payment recorded. Thank you!</div><?php } ?>

<?php if (isAdmin($user)) { ?>
      <form method="get" action="<?= BASE_URL ?>/payment/payments.php" class="filter-row">
        <label for="period_filter">Rent Month</label>
        <input type="month" id="period_filter" name="period" value="<?= escapeHtml($period) ?>" onchange="this.form.submit()">
        <?php if ($period !== '') { ?><a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/payment/payments.php">Clear</a><?php } ?>
      </form>

      <table class="grid-table">
        <thead>
          <tr>
            <th>Date Paid</th>
            <th>Rent Month</th>
            <th>Renter</th>
            <th>Property / Unit</th>
            <th>Amount</th>
            <th>Method</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $payment) { ?>
            <tr>
              <td><?= escapeHtml($payment['payment_date']) ?></td>
              <td><?= escapeHtml($payment['period']) ?></td>
              <td><?= escapeHtml($payment['renter_name']) ?></td>
              <td><?= escapeHtml($payment['property_name'] . ' #' . $payment['unit_number']) ?></td>
              <td>$<?= number_format((float) $payment['amount'], 2) ?></td>
              <td><?= escapeHtml($payment['method']) ?></td>
            </tr>
          <?php } ?>
          <?php if (!$payments) { ?><tr><td colspan="6">No payments found.</td></tr><?php } ?>
        </tbody>
      </table>

<?php } else { ?>

      <?php if ($lease) { ?>
        <section class="panel">
          <h2>My Lease</h2>
          <dl class="detail-list">
            <dt>Unit</dt>
            <dd><?= escapeHtml($lease['property_name'] . ' #' . $lease['unit_number'] . ', ' . $lease['address'] . ', ' . $lease['city'] . ', ' . $lease['state'] . ' ' . $lease['zip']) ?></dd>

            <dt>Term</dt>
            <dd><?= escapeHtml($lease['start_date']) ?> to <?= escapeHtml($lease['end_date']) ?></dd>

            <dt>Monthly Rent</dt>
            <dd>$<?= number_format((float) $lease['monthly_rent'], 2) ?></dd>

            <dt>Deposit on File</dt>
            <dd>$<?= number_format((float) $lease['deposit'], 2) ?></dd>

            <dt>Balance Due</dt>
            <dd>
              <?php if ($unpaid) { ?>
                <strong>$<?= number_format($amountOwed, 2) ?></strong> for <?= escapeHtml(implode(', ', $unpaid)) ?>
              <?php } else { ?>
                Paid current. Thank you!
              <?php } ?>
            </dd>
          </dl>
        </section>

        <section class="panel">
          <h2>Payment History</h2>
          <table class="simple-table">
            <thead><tr><th>Rent Month</th><th>Date Paid</th><th>Amount</th><th>Method</th></tr></thead>
            <tbody>
              <?php foreach ($payments as $payment) { ?>
                <tr>
                  <td><?= escapeHtml($payment['period']) ?></td>
                  <td><?= escapeHtml($payment['payment_date']) ?></td>
                  <td>$<?= number_format((float) $payment['amount'], 2) ?></td>
                  <td><?= escapeHtml($payment['method']) ?></td>
                </tr>
              <?php } ?>
              <?php if (!$payments) { ?><tr><td colspan="4">No payments yet.</td></tr><?php } ?>
            </tbody>
          </table>
        </section>
      <?php } else { ?>
        <div class="alert alert-warning">No active lease is linked to your account. Contact the office.</div>
      <?php } ?>
<?php } ?>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
