<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Delete Renter';
$activePage = 'renters';
$error = '';

$renterId = cleanId($_GET['renter_id'] ?? ($_POST['renter_id'] ?? 0));
$stmt = $pdo->prepare(
    "SELECT r.*,
            (SELECT COUNT(*) FROM leases l WHERE l.renter_id = r.renter_id) AS lease_count,
            (SELECT COUNT(*) FROM maintenance_requests m WHERE m.renter_id = r.renter_id) AS request_count,
            (SELECT COUNT(*) FROM users us WHERE us.renter_id = r.renter_id) AS account_count
     FROM renters r WHERE r.renter_id = ?"
);
$stmt->execute([$renterId]);
$renter = $stmt->fetch();

if (!$renter) {
    http_response_code(404);
    exit('Renter not found.');
}

$blocked = ((int) $renter['lease_count'] > 0) || ((int) $renter['request_count'] > 0) || ((int) $renter['account_count'] > 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    if ($blocked) {
        $error = 'This renter has lease, maintenance, or login records and cannot be deleted. Set their status to Former instead.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM renters WHERE renter_id = ?');
        $stmt->execute([$renterId]);
        header('Location: ' . BASE_URL . '/renter/renters.php?deleted=1', true, 303);
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/renter/renter-details.php?renter_id=<?= $renterId ?>" class="back" aria-label="Back to renter details"><i class="fa-solid fa-arrow-left"></i></a> Delete Renter</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <div class="form-card">
        <?php if ($blocked) { ?>
          <div class="alert alert-warning">
            This renter has <?= (int) $renter['lease_count'] ?> lease(s),
            <?= (int) $renter['request_count'] ?> maintenance request(s), and
            <?= (int) $renter['account_count'] ?> login account(s) on file, so the record cannot be deleted.
            Set their status to <strong>Former</strong> on the edit page instead.
          </div>
        <?php } else { ?>
          <p>Are you sure you want to delete the renter below? This cannot be undone.</p>
        <?php } ?>

        <dl class="detail-list">
          <dt>Name</dt>
          <dd><?= escapeHtml($renter['first_name'] . ' ' . $renter['last_name']) ?></dd>

          <dt>Email</dt>
          <dd><?= escapeHtml($renter['email']) ?></dd>

          <dt>Status</dt>
          <dd><?= escapeHtml($renter['status']) ?></dd>
        </dl>

        <form action="<?= BASE_URL ?>/renter/delete-renter.php?renter_id=<?= $renterId ?>" method="post">
          <?= csrfField() ?>
          <input type="hidden" name="renter_id" value="<?= $renterId ?>">
          <div class="form-buttons">
            <a href="<?= BASE_URL ?>/renter/renter-details.php?renter_id=<?= $renterId ?>" class="btn btn-secondary">Cancel</a>
            <?php if (!$blocked) { ?>
              <button type="submit" class="btn btn-danger">Yes, delete renter</button>
            <?php } ?>
          </div>
        </form>
      </div>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
