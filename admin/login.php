<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;

if (Auth::check('admin')) {
    redirect('admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $res = Auth::loginAdmin(trim($_POST['login_id'] ?? ''), (string) ($_POST['password'] ?? ''));
    if ($res['ok']) {
        redirect('admin/index.php');
    }
    $error = $res['error'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — <?= e(get_setting('business_name')) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="prx-card p-4 p-md-5 w-100" style="max-width:430px;">
    <div class="text-center mb-4">
      <img src="<?= e(base_url(get_setting('logo_path', 'assets/images/logo.svg'))) ?>" alt="Logo" height="42" class="mb-3">
      <h4 class="fw-bold mb-1">Administrator Login</h4>
      <p class="small text-muted">Sign in to manage Prakash Digital X-Ray &amp; Ultrasound</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= Csrf::field() ?>
      <div class="mb-3">
        <label class="form-label fw-semibold small">Admin Login ID</label>
        <input type="text" name="login_id" class="form-control" required autofocus>
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold small">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-prx-primary w-100 py-2">Sign In</button>
    </form>
    <div class="text-center mt-3 small">
      <a href="<?= e(base_url('staff/login.php')) ?>">Staff / Operator Login</a> &bull; <a href="<?= e(base_url('index.php')) ?>">Public Website</a>
    </div>
  </div>
</body>
</html>
