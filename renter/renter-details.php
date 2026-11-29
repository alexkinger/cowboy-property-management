<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../db/queries.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Renter Details';
$activePage = 'renters';

$renterId = cleanId($_GET['renter_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM renters WHERE renter_id = ?');
$stmt->execute([$renterId]);
$renter = $stmt->fetch();

if (!$renter) {
    http_response_code(404);
    exit('Renter not found.');
}

// Lease history with unit + property (JOIN).
$stmt = $pdo->prepare(
    "SELECT l.lease_id, l.start_date, l.end_date, l.monthly_rent, l.status,
            u.unit_number, p.property_name
     FROM leases l
     JOIN units u ON u.unit_id = l.unit_id
     JOIN properties p ON p.property_id = u.property_id
     WHERE l.renter_id = ?
     ORDER BY l.start_date DESC"
);
$stmt->execute([$renterId]);
$leases = $stmt->fetchAll();

$activeLease = getActiveLeaseForRenter($pdo, $renterId);
$unpaid = $activeLease ? getUnpaidPeriods($pdo, $activeLease) : [];
$amountOwed = $activeLease ? count($unpaid) * (float) $activeLease['monthly_rent'] : 0;

require_once __DIR__ . '/../includes/header.php';
?>
<div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

  <main class="content">
    <div class="page-head">
      <h1 class="page-title"><?= escapeHtml($renter['first_name'] . ' ' . $renter['last_name']) ?></h1>
    </div>

    <dl class="detail-list">
      <dt>Name</dt>
      <dd><?= escapeHtml($renter['first_name'] . ' ' . $renter['last_name']) ?></dd>

      <dt>Email</dt>
      <dd><?= escapeHtml($renter['email']) ?></dd>

      <dt>Phone</dt>
      <dd><?= escapeHtml($renter['phone'] ?? '') ?></dd>

      <dt>Status</dt>
      <dd><?= escapeHtml($renter['status']) ?></dd>

      <dt>Balance Due</dt>
      <dd><?= $activeLease ? '$' . number_format($amountOwed, 2) . ' (' . count($unpaid) . ' unpaid month(s))' : 'No active lease' ?></dd>
    </dl>

    <h2 class="panel-title">Lease History</h2>
    <table class="simple-table">
      <thead><tr><th>Property / Unit</th><th>Start</th><th>End</th><th>Rent</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($leases as $lease) { ?>
          <tr>
            <td><?= escapeHtml($lease['property_name'] . ' #' . $lease['unit_number']) ?></td>
            <td><?= escapeHtml($lease['start_date']) ?></td>
            <td><?= escapeHtml($lease['end_date']) ?></td>
            <td>$<?= number_format((float) $lease['monthly_rent']) ?></td>
            <td><?= escapeHtml($lease['status']) ?></td>
            <td><a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/lease/lease-details.php?lease_id=<?= (int) $lease['lease_id'] ?>">View</a></td>
          </tr>
        <?php } ?>
        <?php if (!$leases) { ?><tr><td colspan="6">No leases on file.</td></tr><?php } ?>
      </tbody>
    </table>

    <div class="detail-actions">
      <a class="btn btn-primary" href="<?= BASE_URL ?>/renter/edit-renter.php?renter_id=<?= $renterId ?>">Edit</a>
      <a class="btn btn-danger" href="<?= BASE_URL ?>/renter/delete-renter.php?renter_id=<?= $renterId ?>">Delete</a>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/renter/renters.php">Back to renters</a>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
