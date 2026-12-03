<?php
// Role-aware sidebar. Pages set $activePage to: 'dashboard', 'units', 'renters',
// 'leases', 'maintenance', 'payments', 'reports', 'users' or 'profile'.
// Admins see management links; Renters see only their own pages.
// ROLE-AWARE NAV is for usability only. The real gate is requireRole /
// the ownership check on each page. Hiding a link is not a security boundary.
$activePage = $activePage ?? '';
$navClass = static fn(string $key): string => $activePage === $key ? ' class="active"' : '';
$navRole = $_SESSION['role'] ?? '';
?>
    <nav class="sidebar">
      <ul>
        <li><a href="<?= BASE_URL ?>/index.php"<?= $navClass('dashboard') ?>><i class="fa-solid fa-house-chimney"></i> Dashboard</a></li>
<?php if ($navRole === 'Admin') { ?>
        <li><a href="<?= BASE_URL ?>/unit/units.php"<?= $navClass('units') ?>><i class="fa-solid fa-building"></i> Units</a></li>
        <li><a href="<?= BASE_URL ?>/renter/renters.php"<?= $navClass('renters') ?>><i class="fa-solid fa-people-group"></i> Renters</a></li>
        <li><a href="<?= BASE_URL ?>/lease/leases.php"<?= $navClass('leases') ?>><i class="fa-solid fa-file-signature"></i> Leases</a></li>
        <li><a href="<?= BASE_URL ?>/payment/payments.php"<?= $navClass('payments') ?>><i class="fa-solid fa-money-check-dollar"></i> Payments</a></li>
        <li><a href="<?= BASE_URL ?>/maintenance/maintenance.php"<?= $navClass('maintenance') ?>><i class="fa-solid fa-wrench"></i> Maintenance</a></li>
        <li><a href="<?= BASE_URL ?>/reports/reports.php"<?= $navClass('reports') ?>><i class="fa-solid fa-chart-column"></i> Reports</a></li>
        <li><a href="<?= BASE_URL ?>/user/users.php"<?= $navClass('users') ?>><i class="fa-solid fa-user-gear"></i> Users</a></li>
<?php } else { ?>
        <li><a href="<?= BASE_URL ?>/payment/payments.php"<?= $navClass('payments') ?>><i class="fa-solid fa-money-check-dollar"></i> My Lease &amp; Payments</a></li>
        <li><a href="<?= BASE_URL ?>/maintenance/maintenance.php"<?= $navClass('maintenance') ?>><i class="fa-solid fa-wrench"></i> Maintenance</a></li>
<?php } ?>
        <li><a href="<?= BASE_URL ?>/user/profile.php"<?= $navClass('profile') ?>><i class="fa-regular fa-user"></i> My Profile</a></li>
      </ul>
      <hr>
      <ul>
        <li><a href="<?= BASE_URL ?>/logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a></li>
      </ul>
    </nav>
