<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Delete Lease';
$activePage = 'leases';
$error = '';

$leaseId = cleanId($_GET['lease_id'] ?? ($_POST['lease_id'] ?? 0));
$stmt = $pdo->prepare(
    "SELECT l.*, r.first_name || ' ' || r.last_name AS renter_name,
            u.unit_number, p.property_name,
            (SELECT COUNT(*) FROM payments pay WHERE pay.lease_id = l.lease_id) AS payment_count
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

$blocked = (int) $lease['payment_count'] > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    if ($blocked) {
        $error = 'This lease has payment history and cannot be deleted. Set its status to Ended instead.';
    } else {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM leases WHERE lease_id = ?')->execute([$leaseId]);
            if ($lease['status'] === 'Active') {
                $pdo->prepare("UPDATE units SET status = 'Vacant' WHERE unit_id = ?")->execute([(int) $lease['unit_id']]);
            }
            $pdo->commit();
            header('Location: ' . BASE_URL . '/lease/leases.php?deleted=1', true, 303);
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $error = 'Unable to delete the lease right now.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/lease/lease-details.php?lease_id=<?= $leaseId ?>" class="back" aria-label="Back to lease details"><i class="fa-solid fa-arrow-left"></i></a> Delete Lease</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <div class="form-card">
        <?php if ($blocked) { ?>
          <div class="alert alert-warning">
            This lease has <?= (int) $lease['payment_count'] ?> payment record(s), so it cannot be deleted.
            Set its status to <strong>Ended</strong> on the edit page instead.
          </div>
        <?php } else { ?>
          <p>Are you sure you want to delete the lease below? This cannot be undone.</p>
        <?php } ?>

        <dl class="detail-list">
          <dt>Renter</dt>
          <dd><?= escapeHtml($lease['renter_name']) ?></dd>

          <dt>Unit</dt>
          <dd><?= escapeHtml($lease['property_name'] . ' #' . $lease['unit_number']) ?></dd>

          <dt>Term</dt>
          <dd><?= escapeHtml($lease['start_date']) ?> to <?= escapeHtml($lease['end_date']) ?></dd>

          <dt>Status</dt>
          <dd><?= escapeHtml($lease['status']) ?></dd>
        </dl>

        <form action="<?= BASE_URL ?>/lease/delete-lease.php?lease_id=<?= $leaseId ?>" method="post">
          <?= csrfField() ?>
          <input type="hidden" name="lease_id" value="<?= $leaseId ?>">
          <div class="form-buttons">
            <a href="<?= BASE_URL ?>/lease/lease-details.php?lease_id=<?= $leaseId ?>" class="btn btn-secondary">Cancel</a>
            <?php if (!$blocked) { ?>
              <button type="submit" class="btn btn-danger">Yes, delete lease</button>
            <?php } ?>
          </div>
        </form>
      </div>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
