<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Delete Maintenance Request';
$activePage = 'maintenance';

$requestId = cleanId($_GET['request_id'] ?? ($_POST['request_id'] ?? 0));
$stmt = $pdo->prepare(
    "SELECT m.*, u.unit_number, p.property_name
     FROM maintenance_requests m
     JOIN units u ON u.unit_id = m.unit_id
     JOIN properties p ON p.property_id = u.property_id
     WHERE m.request_id = ?"
);
$stmt->execute([$requestId]);
$request = $stmt->fetch();

if (!$request) {
    http_response_code(404);
    exit('Request not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $pdo->prepare('DELETE FROM maintenance_requests WHERE request_id = ?')->execute([$requestId]);
    header('Location: ' . BASE_URL . '/maintenance/maintenance.php?deleted=1', true, 303);
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/maintenance/request-details.php?request_id=<?= $requestId ?>" class="back" aria-label="Back to request details"><i class="fa-solid fa-arrow-left"></i></a> Delete Request</h1>
      </div>

      <div class="form-card">
        <p>Are you sure you want to delete the request below (e.g. a duplicate)? This cannot be undone.</p>

        <dl class="detail-list">
          <dt>Request</dt>
          <dd>REQ-<?= str_pad((string) $requestId, 3, '0', STR_PAD_LEFT) ?></dd>

          <dt>Unit</dt>
          <dd><?= escapeHtml($request['property_name'] . ' #' . $request['unit_number']) ?></dd>

          <dt>Issue</dt>
          <dd><?= escapeHtml($request['issue']) ?></dd>

          <dt>Status</dt>
          <dd><?= escapeHtml($request['status']) ?></dd>
        </dl>

        <form action="<?= BASE_URL ?>/maintenance/delete-maintenance.php?request_id=<?= $requestId ?>" method="post">
          <?= csrfField() ?>
          <input type="hidden" name="request_id" value="<?= $requestId ?>">
          <div class="form-buttons">
            <a href="<?= BASE_URL ?>/maintenance/request-details.php?request_id=<?= $requestId ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-danger">Yes, delete request</button>
          </div>
        </form>
      </div>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
