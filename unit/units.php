<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
// Two lines protect every admin page. Authenticate first, then authorize.
$user = requireLogin($pdo);          // session guard (check session)
requireRole($user, ['Admin']);       // role check -> unauthorized.php if not Admin

$pageTitle = 'Unit Management';
$activePage = 'units';

$search = cleanText($_GET['q'] ?? '', 60);

// Units with their property and current renter (if occupied). LEFT JOINs keep vacant units.
$sql = "SELECT u.unit_id, u.unit_number, u.status, u.bed, u.bath, u.price,
               p.property_name,
               r.first_name || ' ' || r.last_name AS renter_name
        FROM units u
        JOIN properties p ON p.property_id = u.property_id
        LEFT JOIN leases l ON l.unit_id = u.unit_id AND l.status = 'Active'
        LEFT JOIN renters r ON r.renter_id = l.renter_id
        WHERE 1=1";
$args = [];
if ($search !== '') {
    $sql .= " AND (u.unit_number LIKE ? OR p.property_name LIKE ? OR r.first_name || ' ' || r.last_name LIKE ?)";
    $like = '%' . $search . '%';
    $args = [$like, $like, $like];
}
$sql .= ' ORDER BY p.property_name, u.unit_number';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$units = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title">Unit Management</h1>
        <a href="<?= BASE_URL ?>/unit/add-unit.php" class="btn btn-primary">+ Add Unit</a>
      </div>

      <?php if (!empty($_GET['saved'])) { ?><div class="alert alert-success">Unit saved.</div><?php } ?>
      <?php if (!empty($_GET['deleted'])) { ?><div class="alert alert-success">Unit deleted.</div><?php } ?>

      <form method="get" action="<?= BASE_URL ?>/unit/units.php">
        <input type="text" class="search" name="q" value="<?= escapeHtml($search) ?>"
               placeholder="Search by unit, property, or renter..." aria-label="Search units">
      </form>

      <div class="table-box">
        <table class="simple-table">
          <thead>
            <tr>
              <th>Unit</th>
              <th>Property</th>
              <th>Bed/Bath</th>
              <th>Rent</th>
              <th>Status</th>
              <th>Renter</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($units as $unit) { ?>
              <tr>
                <td><?= escapeHtml($unit['unit_number']) ?></td>
                <td><?= escapeHtml($unit['property_name']) ?></td>
                <td><?= (int) $unit['bed'] ?> / <?= escapeHtml($unit['bath']) ?></td>
                <td>$<?= number_format((float) $unit['price']) ?></td>
                <td><?= escapeHtml($unit['status']) ?></td>
                <td><?= escapeHtml($unit['renter_name'] ?? '') ?></td>
                <td class="actions">
                  <a href="<?= BASE_URL ?>/unit/edit-unit.php?unit_id=<?= (int) $unit['unit_id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                  <a href="<?= BASE_URL ?>/unit/delete-unit.php?unit_id=<?= (int) $unit['unit_id'] ?>" title="Delete"><i class="fa-solid fa-trash-can"></i></a>
                  <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/unit/unit-details.php?unit_id=<?= (int) $unit['unit_id'] ?>">View</a>
                </td>
              </tr>
            <?php } ?>
            <?php if (!$units) { ?>
              <tr><td colspan="7">No units match your search.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
