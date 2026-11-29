<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Delete Unit';
$activePage = 'units';
$error = '';

$unitId = cleanId($_GET['unit_id'] ?? ($_POST['unit_id'] ?? 0));
$stmt = $pdo->prepare(
    "SELECT u.*, p.property_name,
            (SELECT COUNT(*) FROM leases l WHERE l.unit_id = u.unit_id) AS lease_count,
            (SELECT COUNT(*) FROM maintenance_requests m WHERE m.unit_id = u.unit_id) AS request_count
     FROM units u
     JOIN properties p ON p.property_id = u.property_id
     WHERE u.unit_id = ?"
);
$stmt->execute([$unitId]);
$unit = $stmt->fetch();

if (!$unit) {
    http_response_code(404);
    exit('Unit not found.');
}

$blocked = ((int) $unit['lease_count'] > 0) || ((int) $unit['request_count'] > 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    if ($blocked) {
        $error = 'This unit has lease or maintenance history and cannot be deleted. Mark it Unavailable instead.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM units WHERE unit_id = ?');
        $stmt->execute([$unitId]);
        header('Location: ' . BASE_URL . '/unit/units.php?deleted=1', true, 303);
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/unit/unit-details.php?unit_id=<?= $unitId ?>" class="back" aria-label="Back to unit details"><i class="fa-solid fa-arrow-left"></i></a> Delete Unit</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <div class="form-card">
        <?php if ($blocked) { ?>
          <div class="alert alert-warning">
            This unit has <?= (int) $unit['lease_count'] ?> lease record(s) and
            <?= (int) $unit['request_count'] ?> maintenance record(s), so it cannot be deleted.
            Mark it <strong>Unavailable</strong> on the edit page instead.
          </div>
        <?php } else { ?>
          <p>Are you sure you want to delete the unit below? This cannot be undone.</p>
        <?php } ?>

        <dl class="detail-list">
          <dt>Unit</dt>
          <dd><?= escapeHtml($unit['unit_number']) ?></dd>

          <dt>Property</dt>
          <dd><?= escapeHtml($unit['property_name']) ?></dd>

          <dt>Status</dt>
          <dd><?= escapeHtml($unit['status']) ?></dd>

          <dt>Rent</dt>
          <dd>$<?= number_format((float) $unit['price'], 2) ?></dd>
        </dl>

        <form action="<?= BASE_URL ?>/unit/delete-unit.php?unit_id=<?= $unitId ?>" method="post">
          <?= csrfField() ?>
          <input type="hidden" name="unit_id" value="<?= $unitId ?>">
          <div class="form-buttons">
            <a href="<?= BASE_URL ?>/unit/unit-details.php?unit_id=<?= $unitId ?>" class="btn btn-secondary">Cancel</a>
            <?php if (!$blocked) { ?>
              <button type="submit" class="btn btn-danger">Yes, delete unit</button>
            <?php } ?>
          </div>
        </form>
      </div>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
