<?php
require_once __DIR__ . '/db/db.php';
require_once __DIR__ . '/db/queries.php';
require_once __DIR__ . '/security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

if (isAdmin($user)) {
    // KPI queries
    $unitTotals = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'Occupied' THEN 1 ELSE 0 END) AS occupied,
                SUM(CASE WHEN status = 'Vacant' THEN 1 ELSE 0 END) AS vacant
         FROM units"
    )->fetch();
    $occupancyRate = $unitTotals['total'] > 0
        ? round(100 * $unitTotals['occupied'] / $unitTotals['total'])
        : 0;

    $openRequests = (int) $pdo->query(
        "SELECT COUNT(*) FROM maintenance_requests WHERE status <> 'Completed'"
    )->fetchColumn();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE period = ?');
    $stmt->execute([currentPeriod()]);
    $collectedThisMonth = (float) $stmt->fetchColumn();

    $overdue = getOverdueLeases($pdo);
    $overdueAmount = array_sum(array_column($overdue, 'amount_owed'));

    // Recent maintenance requests (JOIN with units + properties)
    $recentRequests = $pdo->query(
        "SELECT m.request_id, m.issue, m.status, m.submit_date,
                u.unit_number, p.property_name
         FROM maintenance_requests m
         JOIN units u ON u.unit_id = m.unit_id
         JOIN properties p ON p.property_id = u.property_id
         ORDER BY m.submit_date DESC, m.request_id DESC
         LIMIT 5"
    )->fetchAll();
} else {
    $renterId = sessionRenterId($user);
    $lease = $renterId ? getActiveLeaseForRenter($pdo, $renterId) : null;
    $unpaid = $lease ? getUnpaidPeriods($pdo, $lease) : [];
    $amountOwed = $lease ? count($unpaid) * (float) $lease['monthly_rent'] : 0;

    $myRequests = [];
    if ($renterId) {
        $stmt = $pdo->prepare(
            "SELECT m.request_id, m.issue, m.status, m.submit_date, u.unit_number
             FROM maintenance_requests m
             JOIN units u ON u.unit_id = m.unit_id
             WHERE m.renter_id = ?
             ORDER BY m.submit_date DESC, m.request_id DESC
             LIMIT 5"
        );
        $stmt->execute([$renterId]);
        $myRequests = $stmt->fetchAll();
    }
}

function statusBadge($status)
{
    $class = ['Pending' => 'badge-pending', 'In progress' => 'badge-in-progress', 'Completed' => 'badge-completed'][$status] ?? 'badge-pending';
    return '<span class="badge ' . $class . '">' . escapeHtml($status) . '</span>';
}

require_once __DIR__ . '/includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/includes/nav.php'; ?>

    <main class="content">
<?php if (isAdmin($user)) { ?>
      <section class="stats">
        <div class="stat-card"><i class="fa-solid fa-building"></i><span class="label">Total Units</span><span class="value"><?= (int) $unitTotals['total'] ?></span></div>
        <div class="stat-card"><i class="fa-solid fa-people-group"></i><span class="label">Occupancy</span><span class="value"><?= $occupancyRate ?>%</span></div>
        <div class="stat-card"><i class="fa-solid fa-house"></i><span class="label">Vacant</span><span class="value"><?= (int) $unitTotals['vacant'] ?></span></div>
        <div class="stat-card"><i class="fa-solid fa-money-check-dollar"></i><span class="label">Collected <?= escapeHtml(date('M Y')) ?></span><span class="value">$<?= number_format($collectedThisMonth) ?></span></div>
        <div class="stat-card"><i class="fa-solid fa-triangle-exclamation"></i><span class="label">Overdue Renters</span><span class="value"><?= count($overdue) ?></span></div>
        <div class="stat-card"><i class="fa-solid fa-wrench"></i><span class="label">Open Requests</span><span class="value"><?= $openRequests ?></span></div>
      </section>

      <section class="panel">
        <h2>Recent Maintenance Requests</h2>
        <table class="simple-table dash-table">
          <thead><tr><th>Property</th><th>Unit</th><th>Issue</th><th>Status</th><th>Submitted</th></tr></thead>
          <tbody>
            <?php foreach ($recentRequests as $req) { ?>
              <tr>
                <td><?= escapeHtml($req['property_name']) ?></td>
                <td><?= escapeHtml($req['unit_number']) ?></td>
                <td><a href="<?= BASE_URL ?>/maintenance/request-details.php?request_id=<?= (int) $req['request_id'] ?>"><?= escapeHtml($req['issue']) ?></a></td>
                <td><?= statusBadge($req['status']) ?></td>
                <td><?= escapeHtml($req['submit_date']) ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </section>

      <?php if ($overdue) { ?>
      <section class="panel">
        <h2>Overdue Rent (<?= count($overdue) ?>)</h2>
        <table class="simple-table dash-table">
          <thead><tr><th>Renter</th><th>Property / Unit</th><th>Months Owed</th><th>Amount</th></tr></thead>
          <tbody>
            <?php foreach ($overdue as $row) { ?>
              <tr>
                <td><?= escapeHtml($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= escapeHtml($row['property_name'] . ' #' . $row['unit_number']) ?></td>
                <td><?= (int) $row['months_owed'] ?></td>
                <td>$<?= number_format($row['amount_owed'], 2) ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </section>
      <?php } ?>

      <div class="dash-actions">
        <a href="<?= BASE_URL ?>/unit/add-unit.php" class="btn btn-primary">+ Add Unit</a>
        <a href="<?= BASE_URL ?>/lease/add-lease.php" class="btn btn-primary">+ New Lease</a>
        <a href="<?= BASE_URL ?>/reports/reports.php" class="btn btn-primary">View Reports</a>
      </div>

<?php } else { ?>

      <section class="panel">
        <h2>Welcome, <?= escapeHtml($user['full_name']) ?></h2>
        <?php if ($lease) { ?>
          <p>
            Your home: <strong><?= escapeHtml($lease['property_name']) ?> #<?= escapeHtml($lease['unit_number']) ?></strong>,
            <?= escapeHtml($lease['address'] . ', ' . $lease['city'] . ', ' . $lease['state'] . ' ' . $lease['zip']) ?><br>
            Lease: <?= escapeHtml($lease['start_date']) ?> to <?= escapeHtml($lease['end_date']) ?>
            at $<?= number_format((float) $lease['monthly_rent'], 2) ?>/month
          </p>
        <?php } else { ?>
          <p>No active lease is linked to your account. Contact the office for help.</p>
        <?php } ?>
      </section>

      <?php if ($lease) { ?>
      <section class="stats">
        <div class="stat-card"><i class="fa-solid fa-money-check-dollar"></i><span class="label">Monthly Rent</span><span class="value">$<?= number_format((float) $lease['monthly_rent']) ?></span></div>
        <div class="stat-card"><i class="fa-solid fa-triangle-exclamation"></i><span class="label">Balance Due</span><span class="value">$<?= number_format($amountOwed, 2) ?></span></div>
        <div class="stat-card"><i class="fa-solid fa-calendar-check"></i><span class="label">Unpaid Months</span><span class="value"><?= count($unpaid) ?></span></div>
      </section>
      <?php } ?>

      <section class="panel">
        <h2>My Recent Maintenance Requests</h2>
        <table class="simple-table dash-table">
          <thead><tr><th>Unit</th><th>Issue</th><th>Status</th><th>Submitted</th></tr></thead>
          <tbody>
            <?php foreach ($myRequests as $req) { ?>
              <tr>
                <td><?= escapeHtml($req['unit_number']) ?></td>
                <td><a href="<?= BASE_URL ?>/maintenance/request-details.php?request_id=<?= (int) $req['request_id'] ?>"><?= escapeHtml($req['issue']) ?></a></td>
                <td><?= statusBadge($req['status']) ?></td>
                <td><?= escapeHtml($req['submit_date']) ?></td>
              </tr>
            <?php } ?>
            <?php if (!$myRequests) { ?>
              <tr><td colspan="4">No requests yet.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </section>

      <div class="dash-actions">
        <a href="<?= BASE_URL ?>/payment/make-payment.php" class="btn btn-primary">Make a Payment</a>
        <a href="<?= BASE_URL ?>/maintenance/add-maintenance.php" class="btn btn-primary">+ New Maintenance Request</a>
      </div>
<?php } ?>
    </main>
  </div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
