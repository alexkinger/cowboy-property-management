<?php
require_once __DIR__ . '/db/db.php';
require_once __DIR__ . '/security/auth.php';

startSecureSession();
$pdo = openDatabase();
$error = '';
$message = '';

if (!empty($_GET['logged_out'])) {
    $message = 'You have been logged out.';
}
if (!empty($_GET['expired'])) {
    $message = 'Your session expired due to inactivity. Please log in again.';
}
if (!empty($_GET['inactive'])) {
    $message = 'This account is inactive or no longer available.';
}

// LOGIN (authentication). Order: CSRF check -> authenticateUser
// (prepared SELECT + password_verify) -> establishSession (fresh session id)
// -> 303 redirect to the dashboard. Failure shows one generic message.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    try {
        $user = authenticateUser($pdo, $_POST['username'] ?? '', $_POST['password'] ?? '');
        establishSession($user);
        header('Location: ' . BASE_URL . '/index.php', true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $error = 'Unable to log in right now.';
    }
}

csrfToken();
$pageTitle = 'Sign In';
$showSiteHeader = false;
require __DIR__ . '/includes/header.php';
?>
  <header class="login-header">
    <i class="fa-solid fa-house-chimney"></i>
    <h1>Cowboy Property Management</h1>
  </header>

  <main class="login-body">
    <h2>Sign In</h2>

    <?php if ($message): ?><div class="alert alert-info"><?= escapeHtml($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= escapeHtml($error) ?></div><?php endif; ?>

    <form action="<?= BASE_URL ?>/login.php" method="post">
      <?= csrfField() ?>
      <div class="login-field">
        <i class="fa-regular fa-user"></i>
        <input type="text" name="username" placeholder="Username" aria-label="Username" required
               maxlength="30" value="<?= escapeHtml($_POST['username'] ?? '') ?>">
      </div>

      <div class="login-field">
        <i class="fa-solid fa-lock"></i>
        <input type="password" name="password" placeholder="Password" aria-label="Password" required>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Log In</button>
    </form>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
