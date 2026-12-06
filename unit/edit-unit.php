<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Edit Unit';
$activePage = 'units';
$error = '';

$unitId = cleanId($_GET['unit_id'] ?? ($_POST['unit_id'] ?? 0));
$stmt = $pdo->prepare('SELECT * FROM units WHERE unit_id = ?');
$stmt->execute([$unitId]);
$unit = $stmt->fetch();

if (!$unit) {
    http_response_code(404);
    exit('Unit not found.');
}

$properties = $pdo->query('SELECT property_id, property_name FROM properties ORDER BY property_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $form = [
        'property_id' => cleanId($_POST['property_id'] ?? 0),
        'unit_number' => cleanText($_POST['unit_number'] ?? '', 20),
        'bed' => min(50, cleanId($_POST['bed'] ?? 1)),
        'bath' => cleanNumber($_POST['bath'] ?? 1, 50),
        'price' => cleanMoney($_POST['price'] ?? ''),
        'status' => cleanChoice($_POST['status'] ?? '', ['Vacant', 'Occupied', 'Unavailable'], ''),
        'notes' => cleanText($_POST['notes'] ?? '', 500),
    ];
    $propertyIds = array_map('intval', array_column($properties, 'property_id'));

    if (!in_array($form['property_id'], $propertyIds, true)) {
        $error = 'Choose a valid property.';
    } elseif ($form['unit_number'] === '') {
        $error = 'Unit number is required.';
    } elseif ($form['bath'] === null) {
        $error = 'Enter a valid bathroom count.';
    } elseif ($form['price'] === null || $form['price'] <= 0) {
        $error = 'Enter a valid monthly rent amount.';
    } elseif ($form['status'] === '') {
        $error = 'Choose a valid status.';
    } else {
        $stmt = $pdo->prepare('UPDATE units SET property_id = ?, unit_number = ?, bed = ?, bath = ?, price = ?, status = ?, notes = ? WHERE unit_id = ?');
        $stmt->execute([$form['property_id'], $form['unit_number'], $form['bed'], $form['bath'], $form['price'], $form['status'], $form['notes'], $unitId]);
        header('Location: ' . BASE_URL . '/unit/units.php?saved=1', true, 303);
        exit;
    }
    // Re-show submitted values on error
    $unit = array_merge($unit, [
        'property_id' => $form['property_id'],
        'unit_number' => $form['unit_number'],
        'bed' => $form['bed'],
        'bath' => $form['bath'],
        'price' => $_POST['price'] ?? $unit['price'],
        'status' => $form['status'] ?: $unit['status'],
        'notes' => $form['notes'],
    ]);
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/unit/units.php" class="back" aria-label="Back to units"><i class="fa-solid fa-arrow-left"></i></a> Edit Unit <?= escapeHtml($unit['unit_number']) ?></h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/unit/edit-unit.php?unit_id=<?= $unitId ?>" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="unit_id" value="<?= $unitId ?>">
        <div class="form-grid">
          <div class="field">
            <label for="property_id">Property *</label>
            <select id="property_id" name="property_id" required>
              <?php foreach ($properties as $property) { ?>
                <option value="<?= (int) $property['property_id'] ?>"<?= (int) $unit['property_id'] === (int) $property['property_id'] ? ' selected' : '' ?>><?= escapeHtml($property['property_name']) ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field"><label for="unit_number">Unit Number *</label><input type="text" id="unit_number" name="unit_number" maxlength="20" value="<?= escapeHtml($unit['unit_number']) ?>" required></div>
          <div class="field"><label for="bed">Bedrooms</label><input type="number" id="bed" name="bed" min="0" step="1" value="<?= (int) $unit['bed'] ?>"></div>
          <div class="field"><label for="bath">Bathrooms</label><input type="number" id="bath" name="bath" min="0" step="0.5" value="<?= escapeHtml($unit['bath']) ?>"></div>
          <div class="field"><label for="price">Rent Amount (Monthly) *</label><input type="number" id="price" name="price" min="0" step="0.01" value="<?= escapeHtml($unit['price']) ?>" required></div>
          <div class="field">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
              <?php foreach (['Vacant', 'Occupied', 'Unavailable'] as $statusOption) { ?>
                <option value="<?= $statusOption ?>"<?= $unit['status'] === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field full"><label for="notes">Notes (Optional)</label><textarea id="notes" name="notes"><?= escapeHtml($unit['notes'] ?? '') ?></textarea></div>
        </div>
        <div class="form-buttons">
          <a href="<?= BASE_URL ?>/unit/units.php" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save Unit</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
