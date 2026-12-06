<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'Add Unit';
$activePage = 'units';
$error = '';

$properties = $pdo->query('SELECT property_id, property_name FROM properties ORDER BY property_name')->fetchAll();

$form = [
    'property_id' => cleanId($_POST['property_id'] ?? 0),
    'unit_number' => cleanText($_POST['unit_number'] ?? '', 20),
    'bed' => min(50, cleanId($_POST['bed'] ?? 1)),
    'bath' => cleanNumber($_POST['bath'] ?? 1, 50),
    'price' => $_POST['price'] ?? '',
    'status' => cleanChoice($_POST['status'] ?? '', ['Vacant', 'Occupied', 'Unavailable'], 'Vacant'),
    'notes' => cleanText($_POST['notes'] ?? '', 500),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $price = cleanMoney($form['price']);
    $propertyIds = array_column($properties, 'property_id');

    if (!in_array($form['property_id'], array_map('intval', $propertyIds), true)) {
        $error = 'Choose a valid property.';
    } elseif ($form['unit_number'] === '') {
        $error = 'Unit number is required.';
    } elseif ($form['bath'] === null) {
        $error = 'Enter a valid bathroom count.';
    } elseif ($price === null || $price <= 0) {
        $error = 'Enter a valid monthly rent amount.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO units(property_id, unit_number, bed, bath, price, status, notes) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$form['property_id'], $form['unit_number'], $form['bed'], $form['bath'], $price, $form['status'], $form['notes']]);
        header('Location: ' . BASE_URL . '/unit/units.php?saved=1', true, 303);
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><a href="<?= BASE_URL ?>/unit/units.php" class="back" aria-label="Back to units"><i class="fa-solid fa-arrow-left"></i></a> Add Unit</h1>
      </div>

      <?php if ($error) { ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php } ?>

      <form class="form-card" action="<?= BASE_URL ?>/unit/add-unit.php" method="post">
        <?= csrfField() ?>
        <div class="form-grid">
          <div class="field">
            <label for="property_id">Property *</label>
            <select id="property_id" name="property_id" required>
              <option value="">Select property...</option>
              <?php foreach ($properties as $property) { ?>
                <option value="<?= (int) $property['property_id'] ?>"<?= $form['property_id'] === (int) $property['property_id'] ? ' selected' : '' ?>><?= escapeHtml($property['property_name']) ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field"><label for="unit_number">Unit Number *</label><input type="text" id="unit_number" name="unit_number" maxlength="20" value="<?= escapeHtml($form['unit_number']) ?>" required></div>
          <div class="field"><label for="bed">Bedrooms</label><input type="number" id="bed" name="bed" min="0" step="1" value="<?= (int) $form['bed'] ?>"></div>
          <div class="field"><label for="bath">Bathrooms</label><input type="number" id="bath" name="bath" min="0" step="0.5" value="<?= escapeHtml($form['bath']) ?>"></div>
          <div class="field"><label for="price">Rent Amount (Monthly) *</label><input type="number" id="price" name="price" min="0" step="0.01" value="<?= escapeHtml($form['price']) ?>" required></div>
          <div class="field">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
              <?php foreach (['Vacant', 'Occupied', 'Unavailable'] as $statusOption) { ?>
                <option value="<?= $statusOption ?>"<?= $form['status'] === $statusOption ? ' selected' : '' ?>><?= $statusOption ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="field full"><label for="notes">Notes (Optional)</label><textarea id="notes" name="notes"><?= escapeHtml($form['notes']) ?></textarea></div>
        </div>
        <div class="form-buttons">
          <a href="<?= BASE_URL ?>/unit/units.php" class="btn btn-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save Unit</button>
        </div>
      </form>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
