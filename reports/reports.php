<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../db/queries.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Reports';
$activePage = 'reports';

$period = cleanPeriod($_GET['period'] ?? '') ?: currentPeriod();

// 1. Monthly rental collection per property:
//    expected rent (active leases) vs collected (payments for the month).
$stmt = $pdo->prepare(
    "SELECT p.property_id, p.property_name,
            COUNT(DISTINCT l.lease_id) AS active_leases,
            SUM(l.monthly_rent) AS expected,
            COALESCE((SELECT SUM(pay.amount)
                      FROM payments pay
                      JOIN leases l2 ON l2.lease_id = pay.lease_id
                      JOIN units u2 ON u2.unit_id = l2.unit_id
                      WHERE u2.property_id = p.property_id AND pay.period = ?), 0) AS collected
     FROM properties p
     LEFT JOIN units u ON u.property_id = p.property_id
     LEFT JOIN leases l ON l.unit_id = u.unit_id AND l.status = 'Active'
     GROUP BY p.property_id
     ORDER BY p.property_name"
);
$stmt->execute([$period]);
$collection = $stmt->fetchAll();
$totalExpected = array_sum(array_map(fn($r) => (float) $r['expected'], $collection));
$totalCollected = array_sum(array_map(fn($r) => (float) $r['collected'], $collection));

// 2. Overdue renters and amounts owed.
$overdue = getOverdueLeases($pdo);
$totalOverdue = array_sum(array_column($overdue, 'amount_owed'));

// 3. Maintenance report: counts by status plus open items.
$maintCounts = $pdo->query(
    "SELECT status, COUNT(*) AS n FROM maintenance_requests GROUP BY status"
)->fetchAll();
$countsByStatus = ['Pending' => 0, 'In progress' => 0, 'Completed' => 0];
foreach ($maintCounts as $row) {
    $countsByStatus[$row['status']] = (int) $row['n'];
}
$openRequests = $pdo->query(
    "SELECT m.request_id, m.issue, m.status, m.submit_date,
            u.unit_number, p.property_name
     FROM maintenance_requests m
     JOIN units u ON u.unit_id = m.unit_id
     JOIN properties p ON p.property_id = u.property_id
     WHERE m.status <> 'Completed'
     ORDER BY m.submit_date ASC"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><i class="fa-solid fa-chart-column"></i> Reports</h1>
      </div>

      <section class="panel">
        <div class="page-head">
          <h2>Monthly Rental Collection by Property</h2>
          <form method="get" action="<?= BASE_URL ?>/reports/reports.php" class="filter-row">
            <label for="period">Month</label>
            <input type="month" id="period" name="period" value="<?= escapeHtml($period) ?>" onchange="this.form.submit()">
          </form>
        </div>
        <table class="simple-table">
          <thead><tr><th>Property</th><th>Active Leases</th><th>Expected</th><th>Collected</th><th>Rate</th></tr></thead>
          <tbody>
            <?php foreach ($collection as $row) { ?>
              <tr>
                <td><?= escapeHtml($row['property_name']) ?></td>
                <td><?= (int) $row['active_leases'] ?></td>
                <td>$<?= number_format((float) $row['expected'], 2) ?></td>
                <td>$<?= number_format((float) $row['collected'], 2) ?></td>
                <td><?= (float) $row['expected'] > 0 ? round(100 * (float) $row['collected'] / (float) $row['expected']) . '%' : '-' ?></td>
              </tr>
            <?php } ?>
          </tbody>
          <tfoot>
            <tr>
              <th>Total</th>
              <th></th>
              <th>$<?= number_format($totalExpected, 2) ?></th>
              <th>$<?= number_format($totalCollected, 2) ?></th>
              <th><?= $totalExpected > 0 ? round(100 * $totalCollected / $totalExpected) . '%' : '-' ?></th>
            </tr>
          </tfoot>
        </table>
      </section>

      <section class="panel">
        <h2>Overdue Renters (total $<?= number_format($totalOverdue, 2) ?>)</h2>
        <table class="simple-table">
          <thead><tr><th>Renter</th><th>Email</th><th>Property / Unit</th><th>Paid Through</th><th>Months Owed</th><th>Amount Owed</th></tr></thead>
          <tbody>
            <?php foreach ($overdue as $row) { ?>
              <tr>
                <td><a href="<?= BASE_URL ?>/renter/renter-details.php?renter_id=<?= (int) $row['renter_id'] ?>"><?= escapeHtml($row['first_name'] . ' ' . $row['last_name']) ?></a></td>
                <td><?= escapeHtml($row['email']) ?></td>
                <td><?= escapeHtml($row['property_name'] . ' #' . $row['unit_number']) ?></td>
                <td><?= escapeHtml($row['paid_through'] ?: 'Never') ?></td>
                <td><?= (int) $row['months_owed'] ?></td>
                <td>$<?= number_format($row['amount_owed'], 2) ?></td>
              </tr>
            <?php } ?>
            <?php if (!$overdue) { ?><tr><td colspan="6">No renters are overdue. Nice.</td></tr><?php } ?>
          </tbody>
        </table>
      </section>

      <section class="panel">
        <h2>Maintenance Report</h2>
        <section class="stats">
          <div class="stat-card"><i class="fa-solid fa-hourglass-half"></i><span class="label">Pending</span><span class="value"><?= $countsByStatus['Pending'] ?></span></div>
          <div class="stat-card"><i class="fa-solid fa-person-digging"></i><span class="label">In Progress</span><span class="value"><?= $countsByStatus['In progress'] ?></span></div>
          <div class="stat-card"><i class="fa-solid fa-circle-check"></i><span class="label">Completed</span><span class="value"><?= $countsByStatus['Completed'] ?></span></div>
        </section>
        <table class="simple-table">
          <thead><tr><th>Request</th><th>Property / Unit</th><th>Issue</th><th>Status</th><th>Submitted</th></tr></thead>
          <tbody>
            <?php foreach ($openRequests as $req) { ?>
              <tr>
                <td><a href="<?= BASE_URL ?>/maintenance/request-details.php?request_id=<?= (int) $req['request_id'] ?>">REQ-<?= str_pad((string) $req['request_id'], 3, '0', STR_PAD_LEFT) ?></a></td>
                <td><?= escapeHtml($req['property_name'] . ' #' . $req['unit_number']) ?></td>
                <td><?= escapeHtml($req['issue']) ?></td>
                <td><?= escapeHtml($req['status']) ?></td>
                <td><?= escapeHtml($req['submit_date']) ?></td>
              </tr>
            <?php } ?>
            <?php if (!$openRequests) { ?><tr><td colspan="5">No open maintenance requests.</td></tr><?php } ?>
          </tbody>
        </table>
      </section>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
