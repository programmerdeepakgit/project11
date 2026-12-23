<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Libraries\EmailTemplates;
use App\Libraries\SmtpMailer;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    if (($_POST['action'] ?? '') === 'test_email') {
        $to = trim($_POST['test_to'] ?? $admin['email']);
        $html = EmailTemplates::wrapLayout('SMTP Test Email', 'Configuration Test', '<p>Your Gmail SMTP integration for <strong>' . e(get_setting('business_name')) . '</strong> is working properly!</p>');
        $res = SmtpMailer::send($to, $admin['name'], 'Test Email — ' . get_setting('business_name'), $html);
        flash('dash', $res['ok'] ? "Test email sent successfully to $to!" : 'Test failed: ' . $res['error'], $res['ok'] ? 'success' : 'danger');
        redirect('admin/email-settings.php');
    }

    $upd = $pdo->prepare("INSERT INTO website_settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'email') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $fields = [
        'smtp_enabled' => !empty($_POST['smtp_enabled']) ? '1' : '0',
        'smtp_host' => trim($_POST['smtp_host'] ?? 'smtp.gmail.com'),
        'smtp_port' => trim($_POST['smtp_port'] ?? '587'),
        'smtp_encryption' => trim($_POST['smtp_encryption'] ?? 'tls'),
        'smtp_username' => trim($_POST['smtp_username'] ?? ''),
        'smtp_from_name' => trim($_POST['smtp_from_name'] ?? get_setting('business_name')),
        'smtp_from_email' => trim($_POST['smtp_from_email'] ?? ''),
    ];
    foreach ($fields as $k => $v) {
        $upd->execute([$k, $v]);
    }
    $newAppPass = trim($_POST['smtp_app_password'] ?? '');
    if ($newAppPass !== '') {
        $upd->execute(['smtp_app_password', str_replace(' ', '', $newAppPass)]);
    }
    audit_log('admin', $admin['id'], $admin['name'], 'email_settings_updated', 'website_settings', null, 'Updated Gmail SMTP configuration');
    flash('dash', 'Gmail SMTP settings saved.', 'success');
    redirect('admin/email-settings.php');
}

$activeDash = 'email-settings';
$dashTitle = 'Gmail SMTP & Email Settings (Admin Only)';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="prx-stat-card">
      <h6 class="fw-bold mb-3">Configure Gmail App Password SMTP</h6>
      <p class="small text-muted">Once configured here, both <strong>Admin</strong> and <strong>Operators</strong> can send branded payment approval emails (with PDF Receipt) and report ready emails (with Report PDF attached) to patients.</p>
      <form method="post">
        <?= Csrf::field() ?>
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" name="smtp_enabled" value="1" id="smtpEn" <?= get_setting('smtp_enabled') === '1' ? 'checked' : '' ?>>
          <label class="form-check-label fw-bold" for="smtpEn">Enable Email Notifications</label>
        </div>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label small fw-semibold">SMTP Host</label><input type="text" name="smtp_host" class="form-control" value="<?= e(get_setting('smtp_host', 'smtp.gmail.com')) ?>" required></div>
          <div class="col-md-3"><label class="form-label small fw-semibold">Port</label><input type="number" name="smtp_port" class="form-control" value="<?= e(get_setting('smtp_port', '587')) ?>" required></div>
          <div class="col-md-3"><label class="form-label small fw-semibold">Encryption</label><select name="smtp_encryption" class="form-select"><option value="tls" <?= get_setting('smtp_encryption')==='tls'?'selected':'' ?>>TLS (587)</option><option value="ssl" <?= get_setting('smtp_encryption')==='ssl'?'selected':'' ?>>SSL (465)</option></select></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">Gmail Address (Username)</label><input type="email" name="smtp_username" class="form-control" value="<?= e(get_setting('smtp_username')) ?>" placeholder="yourcentre@gmail.com"></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">Gmail App Password (16 chars)</label><input type="password" name="smtp_app_password" class="form-control" placeholder="<?= get_setting('smtp_app_password') ? 'Saved (leave blank to keep)' : 'xxxx xxxx xxxx xxxx' ?>"></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">Sender / App Display Name</label><input type="text" name="smtp_from_name" class="form-control" value="<?= e(get_setting('smtp_from_name', get_setting('business_name'))) ?>"></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">From Email (usually same Gmail)</label><input type="email" name="smtp_from_email" class="form-control" value="<?= e(get_setting('smtp_from_email')) ?>"></div>
        </div>
        <button class="btn btn-primary mt-4 px-4">Save SMTP Settings</button>
      </form>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="prx-stat-card mb-3">
      <h6 class="fw-bold mb-2">Send Test Email</h6>
      <form method="post" class="d-flex gap-2">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="test_email">
        <input type="email" name="test_to" class="form-control form-control-sm" value="<?= e($admin['email']) ?>" required>
        <button class="btn btn-sm btn-success text-nowrap">Send Test</button>
      </form>
    </div>
    <div class="prx-stat-card small text-muted">
      <h6 class="fw-bold text-dark">How to get a Gmail App Password</h6>
      <ol class="mb-0 ps-3 d-grid gap-1">
        <li>Enable <strong>2-Step Verification</strong> on your Google Account.</li>
        <li>Go to Google Account &rarr; Security &rarr; <strong>App passwords</strong>.</li>
        <li>Create an App Password for "Mail" and paste the 16-character code here.</li>
      </ol>
    </div>
  </div>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>
