<?php
$user = \App\Core\Auth::user();
$isAdmin = $user && $user['type'] === 'admin';
$activeDash = $activeDash ?? 'home';
$dashTitle = $dashTitle ?? 'Dashboard';

$adminNav = [
    ['home', 'index.php', 'layout-dashboard', 'Home'],
    ['appointments', 'appointments.php', 'calendar', 'Appointments'],
    ['new-appointment', 'new-appointment.php', 'plus-circle', 'New Appointment'],
    ['payment-approvals', 'payment-approvals.php', 'check-square', 'Payment Approvals'],
    ['payments', 'payments.php', 'credit-card', 'Payments'],
    ['services', 'services.php', 'stethoscope', 'Services'],
    ['doctors', 'doctors.php', 'user-round', 'Doctors'],
    ['staff', 'staff.php', 'users', 'Staff Management'],
    ['expenses', 'expenses.php', 'receipt', 'Expenses'],
    ['coupons', 'coupons.php', 'ticket', 'Coupons'],
    ['reports', 'reports.php', 'file-text', 'Reports Management'],
    ['website', 'website.php', 'globe', 'Website Management'],
    ['gallery', 'gallery.php', 'images', 'Gallery'],
    ['newsletter', 'newsletter.php', 'megaphone', 'Newsletter & Updates'],
    ['messages', 'messages.php', 'mail', 'Contact Messages'],
    ['notifications', 'notifications.php', 'bell', 'Notifications'],
    ['payment-settings', 'payment-settings.php', 'qr-code', 'Payment Settings'],
    ['email-settings', 'email-settings.php', 'send', 'Gmail SMTP Settings'],
    ['appointment-settings', 'appointment-settings.php', 'clock', 'Appointment Settings'],
    ['admins', 'admins.php', 'shield', 'Admin Management'],
    ['audit-logs', 'audit-logs.php', 'history', 'Audit Logs'],
    ['analytics-export', 'analytics-export.php', 'bar-chart-3', 'Reports & Exports'],
    ['profile', 'profile.php', 'settings', 'Profile & Security'],
    ['logout', 'logout.php', 'log-out', 'Logout'],
];

$staffNav = [
    ['home', 'index.php', 'layout-dashboard', 'Home'],
    ['appointments', 'appointments.php', 'calendar', 'Appointments'],
    ['new-appointment', 'new-appointment.php', 'plus-circle', 'New Appointment'],
    ['payment-approvals', 'payment-approvals.php', 'check-square', 'Payment Approvals'],
    ['payments', 'payments.php', 'credit-card', 'Payments'],
    ['reports', 'reports.php', 'file-text', 'Report Management'],
    ['profile', 'profile.php', 'user-cog', 'Profile & Password'],
    ['logout', 'logout.php', 'log-out', 'Logout'],
];
$navItems = $isAdmin ? $adminNav : $staffNav;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($dashTitle) ?> — <?= e(get_setting('business_name')) ?></title>
  <link rel="icon" href="<?= e(base_url(get_setting('favicon_path', 'assets/images/favicon.svg'))) ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css?v=20261223-home-v2')) ?>" rel="stylesheet">
</head>
<body>
<div class="prx-dash-wrap">
  <!-- Desktop Sidebar -->
  <aside class="prx-sidebar p-3 d-none d-lg-flex flex-column">
    <div class="bg-white rounded-3 p-2 mb-3 text-center">
      <img src="<?= e(base_url(get_setting('logo_path', 'assets/images/logo.svg'))) ?>" alt="Logo" height="34">
    </div>
    <nav class="nav flex-column flex-grow-1" style="overflow-y:auto;">
      <?php foreach ($navItems as [$key, $href, $icon, $label]): ?>
        <a class="nav-link <?= $activeDash === $key ? 'active' : '' ?>" href="<?= e($href) ?>">
          <i data-lucide="<?= $icon ?>" style="width:17px;height:17px"></i>
          <span><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  </aside>

  <div class="prx-dash-main d-flex flex-column">
    <!-- Top Bar -->
    <header class="bg-white border-bottom px-3 px-md-4 py-2 d-flex justify-content-between align-items-center sticky-top">
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-outline-primary btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#dashMobileNav"><i data-lucide="menu" style="width:18px;height:18px"></i></button>
        <h5 class="mb-0 fw-bold text-dark"><?= e($dashTitle) ?></h5>
      </div>
      <div class="d-flex align-items-center gap-3">
        <div class="dropdown">
          <button class="btn btn-light btn-sm position-relative rounded-circle p-2" data-bs-toggle="dropdown">
            <i data-lucide="bell" style="width:18px;height:18px"></i>
            <span id="prxNotifCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display:none;font-size:10px;">0</span>
          </button>
          <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width:320px;">
            <div class="p-2 border-bottom d-flex justify-content-between align-items-center small fw-bold">
              <span>Notifications</span>
              <?php if ($isAdmin): ?><a href="notifications.php">View All</a><?php endif; ?>
            </div>
            <div id="prxNotifList" style="max-height:280px;overflow-y:auto;"></div>
          </div>
        </div>
        <span class="badge bg-<?= $isAdmin ? 'primary' : 'info text-dark' ?> rounded-pill px-3 py-2"><?= $isAdmin ? 'Admin' : 'Operator' ?></span>
        <span class="small fw-semibold d-none sm-inline d-md-inline"><?= e($user['name'] ?? '') ?></span>
      </div>
    </header>

    <!-- Mobile Sidebar Drawer -->
    <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="dashMobileNav">
      <div class="offcanvas-header">
        <h6 class="offcanvas-title"><?= e(get_setting('business_name')) ?></h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
      </div>
      <div class="offcanvas-body">
        <nav class="nav flex-column">
          <?php foreach ($navItems as [$key, $href, $icon, $label]): ?>
            <a class="nav-link text-white py-2" href="<?= e($href) ?>"><?= e($label) ?></a>
          <?php endforeach; ?>
        </nav>
      </div>
    </div>

    <main class="p-3 p-md-4 flex-grow-1">
      <?php if ($f = flash('dash')): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show"><?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif; ?>
