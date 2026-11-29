<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Leases';
$activePage = 'leases';

$search = cleanText($_GET['q'] ?? '', 60);
$status = cleanChoice($_GET['status'] ?? '', ['Pending', 'Active', 'Ended'], '');

$sql = "SELECT l.lease_id, l.start_date, l.end_date, l.monthly_rent, l.status,
               r.first_name || ' ' || r.last_name AS renter_name,
               u.unit_number, p.property_name
        FROM leases l
        JOIN renters r ON r.renter_id = l.renter_id
        JOIN units u ON u.unit_id = l.unit_id
        JOIN properties p ON p.property_id = u.property_id
        WHERE 1=1";
$args = [];
if ($search !== '') {
    $sql .= " AND (r.first_name || ' ' || r.last_name LIKE ? OR p.property_name LIKE ? OR u.unit_number LIKE ?)";
    $like = '%' . $search . '%';
    $args = [$like, $like, $like];
}
if ($status !== '') {
    $sql .= ' AND l.status = ?';
    $args[] = $status;
}
$sql .= " ORDER BY CASE l.status WHEN 'Active' THEN 0 WHEN 'Pending' THEN 1 ELSE 2 END, l.start_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$leases = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><i class="fa-solid fa-file-signature"></i> Leases</h1>
        <a href="<?= BASE_URL ?>/lease/add-lease.php" class="btn btn-primary">+ New Lease</a>
      </div>

      <?php if (!empty($_GET['saved'])) { ?><div class="alert alert-success">Lease saved.</div><?php } ?>
      <?php if (!empty($_GET['deleted'])) { ?><div class="alert alert-success">Lease deleted.</div><?php } ?>

      <form method="get" action="<?= BASE_URL ?>/lease/leases.php" class="filter-row">
        <div class="search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" name="q" value="<?= escapeHtml($search) ?>" placeholder="Search by renter, property, or unit" aria-label="Search leases">
        </div>
        <label for="status_filter">Status</label>
        <select id="status_filter" name="status" class="status-filter" onchange="this.form.submit()">
          <option value="">All</option>
          <?php foreach (['Pending', 'Active', 'Ended'] as $statusOption) { ?>
            <option value="<?= $statusOption ?>"<?= $status === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
          <?php } ?>
        </select>
      </form>

      <table class="grid-table">
        <thead>
          <tr>
            <th>Renter</th>
            <th>Property / Unit</th>
            <th>Start</th>
            <th>End</th>
            <th>Rent</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($leases as $lease) { ?>
            <tr>
              <td><?= escapeHtml($lease['renter_name']) ?></td>
              <td><?= escapeHtml($lease['property_name'] . ' #' . $lease['unit_number']) ?></td>
              <td><?= escapeHtml($lease['start_date']) ?></td>
              <td><?= escapeHtml($lease['end_date']) ?></td>
              <td>$<?= number_format((float) $lease['monthly_rent']) ?></td>
              <td><?= escapeHtml($lease['status']) ?></td>
              <td class="actions">
                <a href="<?= BASE_URL ?>/lease/edit-lease.php?lease_id=<?= (int) $lease['lease_id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                <a href="<?= BASE_URL ?>/lease/delete-lease.php?lease_id=<?= (int) $lease['lease_id'] ?>" title="Delete"><i class="fa-solid fa-trash-can"></i></a>
                <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/lease/lease-details.php?lease_id=<?= (int) $lease['lease_id'] ?>">View</a>
              </td>
            </tr>
          <?php } ?>
          <?php if (!$leases) { ?>
            <tr><td colspan="7">No leases match your search.</td></tr>
          <?php } ?>
        </tbody>
      </table>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
