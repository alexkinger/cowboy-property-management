<?php
require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/../security/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['Admin']);

$pageTitle = 'User Management';
$activePage = 'users';

$search = cleanText($_GET['q'] ?? '', 60);
$role = cleanChoice($_GET['role'] ?? '', ['Admin', 'Renter'], '');

$sql = "SELECT us.user_id, us.username, us.full_name, us.email, us.role, us.status, us.created_at,
               r.first_name || ' ' || r.last_name AS renter_name
        FROM users us
        LEFT JOIN renters r ON r.renter_id = us.renter_id
        WHERE 1=1";
$args = [];
if ($search !== '') {
    $sql .= ' AND (us.username LIKE ? OR us.full_name LIKE ? OR us.email LIKE ?)';
    $like = '%' . $search . '%';
    array_push($args, $like, $like, $like);
}
if ($role !== '') {
    $sql .= ' AND us.role = ?';
    $args[] = $role;
}
$sql .= ' ORDER BY us.role, us.username';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
  <div class="app">
<?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="content">
      <div class="page-head">
        <h1 class="page-title"><i class="fa-solid fa-user-gear"></i> User Management</h1>
        <a href="<?= BASE_URL ?>/user/add-user.php" class="btn btn-primary">+ Add User</a>
      </div>

      <?php if (!empty($_GET['saved'])) { ?><div class="alert alert-success">User saved.</div><?php } ?>
      <?php if (!empty($_GET['deleted'])) { ?><div class="alert alert-success">User deleted.</div><?php } ?>

      <form method="get" action="<?= BASE_URL ?>/user/users.php" class="filter-row">
        <div class="search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" name="q" value="<?= escapeHtml($search) ?>" placeholder="Search by username, name, or email" aria-label="Search users">
        </div>
        <label for="role_filter">Role</label>
        <select id="role_filter" name="role" class="status-filter" onchange="this.form.submit()">
          <option value="">All</option>
          <?php foreach (['Admin', 'Renter'] as $roleOption) { ?>
            <option value="<?= $roleOption ?>"<?= $role === $roleOption ? ' selected' : '' ?>><?= $roleOption ?></option>
          <?php } ?>
        </select>
      </form>

      <table class="grid-table">
        <thead>
          <tr>
            <th>Username</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Linked Renter</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $account) { ?>
            <tr>
              <td><?= escapeHtml($account['username']) ?></td>
              <td><?= escapeHtml($account['full_name']) ?></td>
              <td><?= escapeHtml($account['email']) ?></td>
              <td><?= escapeHtml($account['role']) ?></td>
              <td><?= escapeHtml($account['status']) ?></td>
              <td><?= escapeHtml($account['renter_name'] ?? '-') ?></td>
              <td class="actions">
                <a href="<?= BASE_URL ?>/user/edit-user.php?user_id=<?= (int) $account['user_id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                <a href="<?= BASE_URL ?>/user/delete-user.php?user_id=<?= (int) $account['user_id'] ?>" title="Delete"><i class="fa-solid fa-trash-can"></i></a>
              </td>
            </tr>
          <?php } ?>
          <?php if (!$users) { ?>
            <tr><td colspan="7">No users match your search.</td></tr>
          <?php } ?>
        </tbody>
      </table>
    </main>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
