<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
// Admins see every request; renters see only their own.

$pageTitle = 'Maintenance Requests';
$activePage = 'maintenance';

$search = cleanText($_GET['q'] ?? '', 60);
$status = cleanChoice($_GET['status'] ?? '', ['Pending', 'In progress', 'Completed'], '');

$sql = "SELECT m.request_id, m.issue, m.status, m.submit_date,
               u.unit_number, p.property_name,
               r.first_name || ' ' || r.last_name AS renter_name
        FROM maintenance_requests m
        JOIN units u ON u.unit_id = m.unit_id
        JOIN properties p ON p.property_id = u.property_id
        LEFT JOIN renters r ON r.renter_id = m.renter_id
        WHERE 1=1";
$args = [];
// OWNERSHIP CHECK in the SQL. This page is shared by both roles, so the
// authorization is a data filter: renters get "AND m.renter_id = ?" with the
// renter id from the session. The browser does not decide identity.
if (!isAdmin($user)) {
    $sql .= ' AND m.renter_id = ?';
    $args[] = sessionRenterId($user);
}
if ($search !== '') {
    $sql .= ' AND (m.issue LIKE ? OR u.unit_number LIKE ? OR p.property_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($args, $like, $like, $like);
}
if ($status !== '') {
    $sql .= ' AND m.status = ?';
    $args[] = $status;
}
$sql .= ' ORDER BY m.submit_date DESC, m.request_id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$requests = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><i class="fa-solid fa-wrench"></i> <?= isAdmin($user) ? 'Maintenance Requests' : 'My Maintenance Requests' ?></h1>
        <a href="<?= BASE_URL ?>/maintenance/add-maintenance.php" class="btn btn-primary">+ New Request</a>
      </div>

      <?php if (!empty($_GET['saved'])) { ?><div class="alert alert-success">Request saved.</div><?php } ?>
      <?php if (!empty($_GET['deleted'])) { ?><div class="alert alert-success">Request deleted.</div><?php } ?>

      <form method="get" action="<?= BASE_URL ?>/maintenance/maintenance.php" class="filter-row">
        <div class="search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" name="q" value="<?= escapeHtml($search) ?>" placeholder="Search by unit, property, or issue" aria-label="Search requests">
        </div>
        <label for="status_filter">Status</label>
        <select id="status_filter" name="status" class="status-filter" onchange="this.form.submit()">
          <option value="">All</option>
          <?php foreach (['Pending', 'In progress', 'Completed'] as $statusOption) { ?>
            <option value="<?= $statusOption ?>"<?= $status === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
          <?php } ?>
        </select>
      </form>

      <table class="grid-table">
        <thead>
          <tr>
            <th>Request</th>
            <th>Property / Unit</th>
            <?php if (isAdmin($user)) { ?><th>Renter</th><?php } ?>
            <th>Issue</th>
            <th>Status</th>
            <th>Date Submitted</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $request) { ?>
            <tr>
              <td>REQ-<?= str_pad((string) $request['request_id'], 3, '0', STR_PAD_LEFT) ?></td>
              <td><?= escapeHtml($request['property_name'] . ' #' . $request['unit_number']) ?></td>
              <?php if (isAdmin($user)) { ?><td><?= escapeHtml($request['renter_name'] ?? 'Staff') ?></td><?php } ?>
              <td><?= escapeHtml($request['issue']) ?></td>
              <td><?= escapeHtml($request['status']) ?></td>
              <td><?= escapeHtml($request['submit_date']) ?></td>
              <td class="actions">
                <?php if (isAdmin($user)) { ?>
                  <a href="<?= BASE_URL ?>/maintenance/edit-maintenance.php?request_id=<?= (int) $request['request_id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                  <a href="<?= BASE_URL ?>/maintenance/delete-maintenance.php?request_id=<?= (int) $request['request_id'] ?>" title="Delete"><i class="fa-solid fa-trash-can"></i></a>
                <?php } ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/maintenance/request-details.php?request_id=<?= (int) $request['request_id'] ?>">View</a>
              </td>
            </tr>
          <?php } ?>
          <?php if (!$requests) { ?>
            <tr><td colspan="7">No requests found.</td></tr>
          <?php } ?>
        </tbody>
      </table>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
