<?php
require_once __DIR__ . '/app/bootstrap.php';
http_response_code(404);
$pageTitle = 'Page Not Found — ' . get_setting('business_name');
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-5 text-center">
  <div class="container py-5">
    <h1 class="display-3 fw-bold text-primary">404</h1>
    <h3 class="fw-bold mb-2">Page Not Found</h3>
    <p class="text-muted mb-4">The page you are looking for might have been moved or is unavailable.</p>
    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-prx-primary px-4">Return to Homepage</a>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>
