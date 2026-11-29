<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
// Admins can view any request; renters only their own.

$pageTitle = 'Request Details';
$activePage = 'maintenance';

$requestId = cleanId($_GET['request_id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT m.*, u.unit_number, p.property_name,
            r.first_name || ' ' || r.last_name AS renter_name
     FROM maintenance_requests m
     JOIN units u ON u.unit_id = m.unit_id
     JOIN properties p ON p.property_id = u.property_id
     LEFT JOIN renters r ON r.renter_id = m.renter_id
     WHERE m.request_id = ?"
);
$stmt->execute([$requestId]);
$request = $stmt->fetch();

if (!$request) {
    http_response_code(404);
    exit('Request not found.');
}

if (!isAdmin($user) && (int) $request['renter_id'] !== sessionRenterId($user)) {
    header('Location: ' . BASE_URL . '/unauthorized.php', true, 302);
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

  <main class="content">
    <div class="page-head">
      <h1 class="page-title">Request REQ-<?= str_pad((string) $requestId, 3, '0', STR_PAD_LEFT) ?></h1>
    </div>

    <dl class="detail-list">
      <dt>Unit</dt>
      <dd><?= escapeHtml($request['property_name'] . ' #' . $request['unit_number']) ?></dd>

      <dt>Submitted By</dt>
      <dd><?= escapeHtml($request['renter_name'] ?? 'Staff') ?></dd>

      <dt>Issue</dt>
      <dd><?= escapeHtml($request['issue']) ?></dd>

      <dt>Description</dt>
      <dd><?= escapeHtml($request['description'] ?? '') ?></dd>

      <dt>Status</dt>
      <dd><?= escapeHtml($request['status']) ?></dd>

      <dt>Date Submitted</dt>
      <dd><?= escapeHtml($request['submit_date']) ?></dd>

      <dt>Date Completed</dt>
      <dd><?= $request['completed_date'] ? escapeHtml($request['completed_date']) : '-' ?></dd>
    </dl>

    <div class="detail-actions">
      <?php if (isAdmin($user)) { ?>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/maintenance/edit-maintenance.php?request_id=<?= $requestId ?>">Edit</a>
        <a class="btn btn-danger" href="<?= BASE_URL ?>/maintenance/delete-maintenance.php?request_id=<?= $requestId ?>">Delete</a>
      <?php } ?>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/maintenance/maintenance.php">Back to requests</a>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
