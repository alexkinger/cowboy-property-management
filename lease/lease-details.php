<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../db/queries.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Lease Details';
$activePage = 'leases';

$leaseId = cleanId($_GET['lease_id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT l.*, r.first_name || ' ' || r.last_name AS renter_name, r.renter_id,
            u.unit_number, p.property_name, p.address, p.city, p.state, p.zip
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

$stmt = $pdo->prepare('SELECT * FROM payments WHERE lease_id = ? ORDER BY period DESC');
$stmt->execute([$leaseId]);
$payments = $stmt->fetchAll();

$unpaid = $lease['status'] === 'Active' ? getUnpaidPeriods($pdo, $lease) : [];
$amountOwed = count($unpaid) * (float) $lease['monthly_rent'];

require_once __DIR__ . '/../includes/header.php';
?>
<div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

  <main class="content">
    <div class="page-head">
      <h1 class="page-title">Lease #<?= $leaseId ?> &mdash; <?= escapeHtml($lease['renter_name']) ?></h1>
    </div>

    <dl class="detail-list">
      <dt>Renter</dt>
      <dd><a href="<?= BASE_URL ?>/renter/renter-details.php?renter_id=<?= (int) $lease['renter_id'] ?>"><?= escapeHtml($lease['renter_name']) ?></a></dd>

      <dt>Unit</dt>
      <dd><?= escapeHtml($lease['property_name'] . ' #' . $lease['unit_number'] . ', ' . $lease['address'] . ', ' . $lease['city'] . ', ' . $lease['state'] . ' ' . $lease['zip']) ?></dd>

      <dt>Term</dt>
      <dd><?= escapeHtml($lease['start_date']) ?> to <?= escapeHtml($lease['end_date']) ?></dd>

      <dt>Monthly Rent</dt>
      <dd>$<?= number_format((float) $lease['monthly_rent'], 2) ?></dd>

      <dt>Deposit</dt>
      <dd>$<?= number_format((float) $lease['deposit'], 2) ?></dd>

      <dt>Status</dt>
      <dd><?= escapeHtml($lease['status']) ?></dd>

      <?php if ($lease['status'] === 'Active') { ?>
        <dt>Balance Due</dt>
        <dd><?= count($unpaid) ? '$' . number_format($amountOwed, 2) . ' (' . escapeHtml(implode(', ', $unpaid)) . ')' : 'Paid current' ?></dd>
      <?php } ?>
    </dl>

    <div class="page-head">
      <h2 class="panel-title">Payment History (<?= count($payments) ?>)</h2>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/payment/make-payment.php?lease_id=<?= $leaseId ?>">+ Record Payment</a>
    </div>
    <table class="simple-table">
      <thead><tr><th>Period</th><th>Date Paid</th><th>Amount</th><th>Method</th></tr></thead>
      <tbody>
        <?php foreach ($payments as $payment) { ?>
          <tr>
            <td><?= escapeHtml($payment['period']) ?></td>
            <td><?= escapeHtml($payment['payment_date']) ?></td>
            <td>$<?= number_format((float) $payment['amount'], 2) ?></td>
            <td><?= escapeHtml($payment['method']) ?></td>
          </tr>
        <?php } ?>
        <?php if (!$payments) { ?><tr><td colspan="4">No payments recorded.</td></tr><?php } ?>
      </tbody>
    </table>

    <div class="detail-actions">
      <a class="btn btn-primary" href="<?= BASE_URL ?>/lease/edit-lease.php?lease_id=<?= $leaseId ?>">Edit</a>
      <a class="btn btn-danger" href="<?= BASE_URL ?>/lease/delete-lease.php?lease_id=<?= $leaseId ?>">Delete</a>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/lease/leases.php">Back to leases</a>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
