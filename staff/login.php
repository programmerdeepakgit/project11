<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;

if (Auth::check('staff')) {
    redirect('staff/index.php');
}

$error = '';
$success = '';
$mode = $_GET['mode'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    if (($_POST['form_mode'] ?? 'login') === 'activate') {
        $code = strtoupper(trim($_POST['staff_code'] ?? ''));
        $secret = trim($_POST['activation_secret'] ?? '');
        $pass = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if (strlen($pass) < 8 || $pass !== $confirm) {
            $error = 'Password must be at least 8 characters and match confirmation.';
            $mode = 'activate';
        } else {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE staff_code = ? AND is_active = 1 AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$code]);
            $st = $stmt->fetch();
            if (!$st || $st['is_activated'] || empty($st['activation_secret_hash']) || !password_verify($secret, $st['activation_secret_hash'])) {
                $error = 'Invalid Staff Code or Activation Secret, or account already activated.';
                $mode = 'activate';
            } else {
                $pdo->prepare("UPDATE staff SET password_hash = ?, is_activated = 1, activation_secret_hash = NULL WHERE id = ?")
                    ->execute([password_hash($pass, PASSWORD_DEFAULT), $st['id']]);
                audit_log('staff', (int) $st['id'], $st['full_name'], 'staff_activated', 'staff', (int) $st['id'], 'First-time password set');
                $success = 'Password set successfully! You can now sign in.';
                $mode = 'login';
            }
        }
    } else {
        $res = Auth::loginStaff(strtoupper(trim($_POST['staff_code'] ?? '')), (string) ($_POST['password'] ?? ''));
        if ($res['ok']) {
            redirect('staff/index.php');
        }
        $error = $res['error'];
        if (!empty($res['needs_activation'])) {
            $mode = 'activate';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff / Operator Login — <?= e(get_setting('business_name')) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="prx-card p-4 p-md-5 w-100" style="max-width:440px;">
    <div class="text-center mb-4">
      <img src="<?= e(base_url(get_setting('logo_path', 'assets/images/logo.svg'))) ?>" alt="Logo" height="42" class="mb-3">
      <h4 class="fw-bold mb-1"><?= $mode === 'activate' ? 'First-Time Staff Activation' : 'Staff / Operator Login' ?></h4>
      <p class="small text-muted">Prakash Digital X-Ray &amp; Ultrasound</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success small"><?= e($success) ?></div><?php endif; ?>

    <?php if ($mode === 'activate'): ?>
      <form method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="form_mode" value="activate">
        <div class="mb-3"><label class="form-label small fw-semibold">Staff Code (e.g. PRX-OP-001)</label><input type="text" name="staff_code" class="form-control text-uppercase" required></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Admin-Issued Activation Secret</label><input type="text" name="activation_secret" class="form-control" required></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Choose New Password (min 8 chars)</label><input type="password" name="password" class="form-control" required minlength="8"></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Confirm Password</label><input type="password" name="password_confirm" class="form-control" required minlength="8"></div>
        <button class="btn btn-prx-primary w-100 py-2">Activate &amp; Set Password</button>
      </form>
      <div class="text-center mt-3 small"><a href="?mode=login">Back to Staff Login</a></div>
    <?php else: ?>
      <form method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="form_mode" value="login">
        <div class="mb-3"><label class="form-label small fw-semibold">Staff Code</label><input type="text" name="staff_code" class="form-control text-uppercase" placeholder="PRX-OP-001" required></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Password</label><input type="password" name="password" class="form-control" required></div>
        <button class="btn btn-prx-primary w-100 py-2">Sign In</button>
      </form>
      <div class="text-center mt-3 small"><a href="?mode=activate">First-time login? Set up password</a> &bull; <a href="<?= e(base_url('index.php')) ?>">Website</a></div>
    <?php endif; ?>
  </div>
</body>
</html>
