<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Renters';
$activePage = 'renters';

$search = cleanText($_GET['q'] ?? '', 60);
$status = cleanChoice($_GET['status'] ?? '', ['Prospect', 'Active', 'Former'], '');

// Renters with their current unit (if any). LEFT JOINs keep prospects visible.
$sql = "SELECT r.renter_id, r.first_name, r.last_name, r.email, r.phone, r.status,
               u.unit_number, p.property_name
        FROM renters r
        LEFT JOIN leases l ON l.renter_id = r.renter_id AND l.status = 'Active'
        LEFT JOIN units u ON u.unit_id = l.unit_id
        LEFT JOIN properties p ON p.property_id = u.property_id
        WHERE 1=1";
$args = [];
if ($search !== '') {
    $sql .= " AND (r.first_name || ' ' || r.last_name LIKE ? OR r.email LIKE ?)";
    $like = '%' . $search . '%';
    $args[] = $like;
    $args[] = $like;
}
if ($status !== '') {
    $sql .= ' AND r.status = ?';
    $args[] = $status;
}
$sql .= ' ORDER BY r.last_name, r.first_name';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$renters = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><i class="fa-solid fa-people-group"></i> Renters</h1>
        <a href="<?= BASE_URL ?>/renter/add-renter.php" class="btn btn-primary">+ Add Renter</a>
      </div>

      <?php if (!empty($_GET['saved'])) { ?><div class="alert alert-success">Renter saved.</div><?php } ?>
      <?php if (!empty($_GET['deleted'])) { ?><div class="alert alert-success">Renter deleted.</div><?php } ?>

      <form method="get" action="<?= BASE_URL ?>/renter/renters.php" class="filter-row">
        <div class="search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" name="q" value="<?= escapeHtml($search) ?>" placeholder="Search by name or email" aria-label="Search renters">
        </div>
        <label for="status_filter">Status</label>
        <select id="status_filter" name="status" class="status-filter" onchange="this.form.submit()">
          <option value="">All</option>
          <?php foreach (['Prospect', 'Active', 'Former'] as $statusOption) { ?>
            <option value="<?= $statusOption ?>"<?= $status === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
          <?php } ?>
        </select>
      </form>

      <table class="grid-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Current Unit</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($renters as $renter) { ?>
            <tr>
              <td><?= escapeHtml($renter['first_name'] . ' ' . $renter['last_name']) ?></td>
              <td><?= escapeHtml($renter['email']) ?></td>
              <td><?= escapeHtml($renter['phone'] ?? '') ?></td>
              <td><?= escapeHtml($renter['status']) ?></td>
              <td><?= $renter['unit_number'] ? escapeHtml($renter['property_name'] . ' #' . $renter['unit_number']) : '-' ?></td>
              <td class="actions">
                <a href="<?= BASE_URL ?>/renter/edit-renter.php?renter_id=<?= (int) $renter['renter_id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                <a href="<?= BASE_URL ?>/renter/delete-renter.php?renter_id=<?= (int) $renter['renter_id'] ?>" title="Delete"><i class="fa-solid fa-trash-can"></i></a>
                <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/renter/renter-details.php?renter_id=<?= (int) $renter['renter_id'] ?>">View</a>
              </td>
            </tr>
          <?php } ?>
          <?php if (!$renters) { ?>
            <tr><td colspan="6">No renters match your search.</td></tr>
          <?php } ?>
        </tbody>
      </table>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
