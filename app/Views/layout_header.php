<?php
$pageTitle = $pageTitle ?? get_setting('business_name', 'Prakash Digital X-Ray & Ultrasound');
$pageDesc = $pageDesc ?? 'Digital X-Ray, Ultrasound, CT Scan & Pathology Centre in Phulwari Sharif, Patna.';
$activeNav = $activeNav ?? '';
$centreName = get_setting('business_name', 'Prakash Digital X-Ray & Ultrasound');
$logoPath = get_setting('logo_path', 'assets/images/logo.svg');
$faviconPath = get_setting('favicon_path', 'assets/images/favicon.svg');
$phone = get_setting('phone_primary', '9835455204');
$whatsapp = get_setting('whatsapp_number', '919835455204');
$hours = get_setting('opening_hours', '9:00 AM – 9:00 PM');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDesc) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDesc) ?>">
  <meta property="og:type" content="website">
  <link rel="icon" href="<?= e(base_url($faviconPath)) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css?v=20261223-home-v2')) ?>" rel="stylesheet">
</head>
<body>
<!-- Top Info Strip -->
<div class="bg-white border-bottom py-1 d-none d-lg-block">
  <div class="container d-flex justify-content-between align-items-center small text-muted">
    <div>
      <span class="me-3"><i data-lucide="map-pin" style="width:14px;height:14px" class="text-primary me-1"></i>B Sector, Phulwari Sharif, Patna 801505</span>
      <span><i data-lucide="clock" style="width:14px;height:14px" class="text-primary me-1"></i><?= e($hours) ?></span>
    </div>
    <div class="d-flex align-items-center gap-3">
      <a href="<?= e(base_url('check-report.php')) ?>" class="fw-semibold text-primary"><i data-lucide="file-check-2" style="width:14px;height:14px" class="me-1"></i>Check Report Status</a>
      <a href="tel:<?= e($phone) ?>" class="fw-semibold text-dark"><i data-lucide="phone" style="width:14px;height:14px" class="text-primary me-1"></i><?= e($phone) ?></a>
    </div>
  </div>
</div>

<!-- Sticky Navbar -->
<nav class="navbar navbar-expand-lg sticky-top prx-navbar py-2">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(base_url('index.php')) ?>">
      <img src="<?= e(base_url($logoPath)) ?>" alt="<?= e($centreName) ?>" height="42">
    </a>

    <div class="d-flex align-items-center gap-2 d-lg-none">
      <a href="<?= e(base_url('book.php')) ?>" class="btn btn-prx-primary btn-sm px-3">Book</a>
      <button class="btn btn-outline-primary btn-sm rounded-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#prxMobileMenu" aria-label="Open menu">
        <i data-lucide="menu" style="width:20px;height:20px"></i>
      </button>
    </div>

    <div class="collapse navbar-collapse" id="prxDesktopNav">
      <ul class="navbar-nav mx-auto gap-1">
        <li class="nav-item"><a class="nav-link prx-nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= e(base_url('index.php')) ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link prx-nav-link <?= $activeNav === 'about' ? 'active' : '' ?>" href="<?= e(base_url('about.php')) ?>">About Us</a></li>
        <li class="nav-item"><a class="nav-link prx-nav-link <?= $activeNav === 'services' ? 'active' : '' ?>" href="<?= e(base_url('services.php')) ?>">Services</a></li>
        <li class="nav-item"><a class="nav-link prx-nav-link <?= $activeNav === 'pricing' ? 'active' : '' ?>" href="<?= e(base_url('pricing.php')) ?>">Pricing</a></li>
        <li class="nav-item"><a class="nav-link prx-nav-link <?= $activeNav === 'doctors' ? 'active' : '' ?>" href="<?= e(base_url('doctors.php')) ?>">Doctors</a></li>
        <li class="nav-item"><a class="nav-link prx-nav-link <?= $activeNav === 'gallery' ? 'active' : '' ?>" href="<?= e(base_url('gallery.php')) ?>">Gallery</a></li>
        <li class="nav-item"><a class="nav-link prx-nav-link <?= $activeNav === 'contact' ? 'active' : '' ?>" href="<?= e(base_url('contact.php')) ?>">Contact Us</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <a href="<?= e(base_url('check-report.php')) ?>" class="btn btn-outline-primary rounded-pill px-3 btn-sm fw-semibold">Report Portal</a>
        <a href="<?= e(base_url('book.php')) ?>" class="btn btn-prx-primary btn-sm">Book Appointment</a>
      </div>
    </div>
  </div>
</nav>

<!-- Mobile Drawer -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="prxMobileMenu">
  <div class="offcanvas-header border-bottom">
    <h6 class="offcanvas-title fw-bold text-primary"><?= e($centreName) ?></h6>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column gap-2">
    <a class="prx-nav-link" href="<?= e(base_url('index.php')) ?>">Home</a>
    <a class="prx-nav-link" href="<?= e(base_url('about.php')) ?>">About Us</a>
    <a class="prx-nav-link" href="<?= e(base_url('services.php')) ?>">Services</a>
    <a class="prx-nav-link" href="<?= e(base_url('pricing.php')) ?>">Pricing</a>
    <a class="prx-nav-link" href="<?= e(base_url('doctors.php')) ?>">Doctors</a>
    <a class="prx-nav-link" href="<?= e(base_url('gallery.php')) ?>">Gallery</a>
    <a class="prx-nav-link" href="<?= e(base_url('check-report.php')) ?>">Check Report Status</a>
    <a class="prx-nav-link" href="<?= e(base_url('contact.php')) ?>">Contact Us</a>
    <hr>
    <a href="<?= e(base_url('book.php')) ?>" class="btn btn-prx-primary w-100">Book Appointment</a>
    <a href="tel:<?= e($phone) ?>" class="btn btn-outline-primary rounded-pill w-100">Call <?= e($phone) ?></a>
  </div>
</div>
