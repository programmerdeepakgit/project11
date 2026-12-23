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
    if (($_POST['action'] ?? '') === 'send_announcement') {
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');
        if (!SmtpMailer::isConfigured()) {
            flash('dash', 'Configure Gmail SMTP in Admin > Gmail SMTP Settings before sending email announcements.', 'warning');
        } else {
            $subs = $pdo->query("SELECT * FROM newsletter_subscribers WHERE is_active = 1 AND email IS NOT NULL AND email != ''")->fetchAll();
            $sent = 0;
            foreach ($subs as $s) {
                $unsub = base_url('api/newsletter.php?unsubscribe=' . urlencode($s['unsubscribe_token']));
                $html = EmailTemplates::announcement($subject, $body, $unsub);
                $res = SmtpMailer::send($s['email'], 'Subscriber', $subject, $html);
                if ($res['ok']) $sent++;
            }
            $pdo->prepare("INSERT INTO announcements (subject, body, recipients_count, sent_count, created_by) VALUES (?, ?, ?, ?, ?)")
                ->execute([$subject, $body, count($subs), $sent, $admin['id']]);
            flash('dash', "Announcement sent to $sent of " . count($subs) . " email subscribers.", 'success');
        }
    }
    redirect('admin/newsletter.php');
}

$subs = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY id DESC LIMIT 100")->fetchAll();
$activeDash = 'newsletter';
$dashTitle = 'Newsletter & Announcements';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="prx-stat-card">
      <h6 class="fw-bold mb-3">Compose Email Announcement</h6>
      <form method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="send_announcement">
        <div class="mb-2"><label class="small fw-semibold">Subject</label><input type="text" name="subject" class="form-control form-control-sm" required></div>
        <div class="mb-3"><label class="small fw-semibold">Message</label><textarea name="body" rows="5" class="form-control form-control-sm" required></textarea></div>
        <button class="btn btn-sm btn-primary px-4">Send to Active Email Subscribers</button>
      </form>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="prx-stat-card">
      <h6 class="fw-bold mb-3">Subscribers (<?= count($subs) ?>)</h6>
      <div style="max-height:320px;overflow-y:auto;">
        <table class="table table-sm small mb-0">
          <thead><tr><th>Email</th><th>Mobile</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($subs as $s): ?>
              <tr><td><?= e($s['email'] ?: '—') ?></td><td><?= e($s['mobile'] ?: '—') ?></td><td><span class="badge bg-<?= $s['is_active']?'success':'secondary' ?>"><?= $s['is_active']?'Active':'Unsubscribed' ?></span></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>
