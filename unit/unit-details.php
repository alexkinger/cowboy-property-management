<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Unit Details';
$activePage = 'units';

$unitId = cleanId($_GET['unit_id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT u.*, p.property_name, p.address, p.city, p.state, p.zip,
            r.first_name || ' ' || r.last_name AS renter_name, l.lease_id
     FROM units u
     JOIN properties p ON p.property_id = u.property_id
     LEFT JOIN leases l ON l.unit_id = u.unit_id AND l.status = 'Active'
     LEFT JOIN renters r ON r.renter_id = l.renter_id
     WHERE u.unit_id = ?"
);
$stmt->execute([$unitId]);
$unit = $stmt->fetch();

if (!$unit) {
    http_response_code(404);
    exit('Unit not found.');
}

$stmt = $pdo->prepare(
    "SELECT request_id, issue, status, submit_date FROM maintenance_requests
     WHERE unit_id = ? ORDER BY submit_date DESC LIMIT 5"
);
$stmt->execute([$unitId]);
$requests = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

  <main class="content">
    <div class="page-head">
      <h1 class="page-title">Unit <?= escapeHtml($unit['unit_number']) ?> &mdash; <?= escapeHtml($unit['property_name']) ?></h1>
    </div>

    <dl class="detail-list">
      <dt>Unit</dt>
      <dd><?= escapeHtml($unit['unit_number']) ?></dd>

      <dt>Property</dt>
      <dd><?= escapeHtml($unit['property_name'] . ', ' . $unit['address'] . ', ' . $unit['city'] . ', ' . $unit['state'] . ' ' . $unit['zip']) ?></dd>

      <dt>Status</dt>
      <dd><?= escapeHtml($unit['status']) ?></dd>

      <dt>Current Renter</dt>
      <dd>
        <?php if ($unit['renter_name']) { ?>
          <?= escapeHtml($unit['renter_name']) ?>
          (<a href="<?= BASE_URL ?>/lease/lease-details.php?lease_id=<?= (int) $unit['lease_id'] ?>">view lease</a>)
        <?php } else { ?>
          None
        <?php } ?>
      </dd>

      <dt>Bed</dt>
      <dd><?= (int) $unit['bed'] ?></dd>

      <dt>Bath</dt>
      <dd><?= escapeHtml($unit['bath']) ?></dd>

      <dt>Rent</dt>
      <dd>$<?= number_format((float) $unit['price'], 2) ?> / month</dd>

      <dt>Notes</dt>
      <dd><?= $unit['notes'] !== '' && $unit['notes'] !== null ? escapeHtml($unit['notes']) : 'None' ?></dd>
    </dl>

    <h2 class="panel-title">Recent Maintenance for This Unit</h2>
    <table class="simple-table">
      <thead><tr><th>Issue</th><th>Status</th><th>Submitted</th></tr></thead>
      <tbody>
        <?php foreach ($requests as $req) { ?>
          <tr>
            <td><a href="<?= BASE_URL ?>/maintenance/request-details.php?request_id=<?= (int) $req['request_id'] ?>"><?= escapeHtml($req['issue']) ?></a></td>
            <td><?= escapeHtml($req['status']) ?></td>
            <td><?= escapeHtml($req['submit_date']) ?></td>
          </tr>
        <?php } ?>
        <?php if (!$requests) { ?><tr><td colspan="3">No maintenance history.</td></tr><?php } ?>
      </tbody>
    </table>

    <div class="detail-actions">
      <a class="btn btn-primary" href="<?= BASE_URL ?>/unit/edit-unit.php?unit_id=<?= $unitId ?>">Edit</a>
      <a class="btn btn-danger" href="<?= BASE_URL ?>/unit/delete-unit.php?unit_id=<?= $unitId ?>">Delete</a>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/unit/units.php">Back to units</a>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
