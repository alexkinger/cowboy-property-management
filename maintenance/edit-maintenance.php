<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Edit Maintenance Request';
$activePage = 'maintenance';
$error = '';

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
    $form = [
        'issue' => cleanText($_POST['issue'] ?? '', 80),
        'description' => cleanText($_POST['description'] ?? '', 1000),
        'status' => cleanChoice($_POST['status'] ?? '', ['Pending', 'In progress', 'Completed'], ''),
    ];

    if ($form['issue'] === '') {
        $error = 'A short issue summary is required.';
    } elseif ($form['status'] === '') {
        $error = 'Choose a valid status.';
    } else {
        $completedDate = $form['status'] === 'Completed'
            ? ($request['completed_date'] ?: date('Y-m-d'))
            : null;
        $stmt = $pdo->prepare('UPDATE maintenance_requests SET issue = ?, description = ?, status = ?, completed_date = ? WHERE request_id = ?');
        $stmt->execute([$form['issue'], $form['description'], $form['status'], $completedDate, $requestId]);
        header('Location: ' . BASE_URL . '/maintenance/maintenance.php?saved=1', true, 303);
        exit;
    }
    $request = array_merge($request, $form);
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/maintenance/maintenance.php" class="back" aria-label="Back to requests"><i class="fa-solid fa-arrow-left"></i></a> Edit Request REQ-<?= str_pad((string) $requestId, 3, '0', STR_PAD_LEFT) ?></h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/maintenance/edit-maintenance.php?request_id=<?= $requestId ?>" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="request_id" value="<?= $requestId ?>">
        <div class="form-grid">
          <div class="field"><label>Unit</label><input type="text" value="<?= escapeHtml($request['property_name'] . ' #' . $request['unit_number']) ?>" disabled></div>
          <div class="field"><label>Submitted</label><input type="text" value="<?= escapeHtml($request['submit_date']) ?>" disabled></div>
          <div class="field"><label for="issue">Issue *</label><input type="text" id="issue" name="issue" maxlength="80" value="<?= escapeHtml($request['issue']) ?>" required></div>
          <div class="field">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
              <?php foreach (['Pending', 'In progress', 'Completed'] as $statusOption) { ?>
                <option value="<?= $statusOption ?>"<?= $request['status'] === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field full"><label for="description">Description</label><textarea id="description" name="description" rows="4"><?= escapeHtml($request['description'] ?? '') ?></textarea></div>
        </div>
        <div class="form-buttons">
          <a href="<?= BASE_URL ?>/maintenance/maintenance.php" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save Request</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
