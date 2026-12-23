<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $act = $_POST['action'] ?? '';
    if ($act === 'general') {
        $upd = $pdo->prepare("INSERT INTO website_settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'appointment') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $upd->execute(['instant_booking_enabled', !empty($_POST['instant_booking_enabled']) ? '1' : '0']);
        $upd->execute(['appointment_prefix', strtoupper(trim($_POST['appointment_prefix'] ?? 'PRX'))]);
        $upd->execute(['working_days', implode(',', $_POST['working_days'] ?? ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'])]);
        flash('dash', 'Appointment settings saved.', 'success');
    } elseif ($act === 'add_holiday') {
        $pdo->prepare("INSERT IGNORE INTO holidays (holiday_date, reason) VALUES (?, ?)")->execute([$_POST['holiday_date'], trim($_POST['reason'])]);
        flash('dash', 'Holiday added.', 'success');
    } elseif ($act === 'del_holiday') {
        $pdo->prepare("DELETE FROM holidays WHERE id = ?")->execute([(int) $_POST['id']]);
        flash('dash', 'Holiday removed.', 'info');
    } elseif ($act === 'update_slots') {
        foreach ($_POST['max_bookings'] ?? [] as $id => $max) {
            $active = isset($_POST['slot_active'][$id]) ? 1 : 0;
            $pdo->prepare("UPDATE time_slots SET max_bookings = ?, is_active = ? WHERE id = ?")->execute([(int) $max, $active, (int) $id]);
        }
        flash('dash', 'Time slots updated.', 'success');
    }
    redirect('admin/appointment-settings.php');
}

$slots = $pdo->query("SELECT * FROM time_slots ORDER BY display_order ASC")->fetchAll();
$holidays = $pdo->query("SELECT * FROM holidays ORDER BY holiday_date DESC")->fetchAll();
$workingDays = explode(',', get_setting('working_days', 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'));

$activeDash = 'appointment-settings';
$dashTitle = 'Appointment & Slot Settings';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="prx-stat-card mb-4">
      <h6 class="fw-bold mb-3">General Booking Rules</h6>
      <form method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="general">
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" name="instant_booking_enabled" value="1" <?= get_setting('instant_booking_enabled','1')==='1'?'checked':'' ?>>
          <label class="form-check-label fw-semibold">Enable Instant Booking ("I am already at the diagnostic centre")</label>
        </div>
        <div class="mb-3"><label class="small fw-semibold">Appointment Number Prefix</label><input type="text" name="appointment_prefix" class="form-control form-control-sm" value="<?= e(get_setting('appointment_prefix','PRX')) ?>"></div>
        <div class="mb-3">
          <label class="small fw-semibold d-block mb-1">Working Days</label>
          <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
            <label class="me-2 small"><input type="checkbox" name="working_days[]" value="<?= $d ?>" <?= in_array($d, $workingDays, true)?'checked':'' ?>> <?= $d ?></label>
          <?php endforeach; ?>
        </div>
        <button class="btn btn-sm btn-primary">Save Rules</button>
      </form>
    </div>

    <div class="prx-stat-card">
      <h6 class="fw-bold mb-3">Holidays</h6>
      <form method="post" class="d-flex gap-2 mb-3">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="add_holiday">
        <input type="date" name="holiday_date" class="form-control form-control-sm" required>
        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason" required>
        <button class="btn btn-sm btn-primary">Add</button>
      </form>
      <ul class="list-group list-group-flush small">
        <?php foreach ($holidays as $h): ?>
          <li class="list-group-item d-flex justify-content-between px-0">
            <span><strong><?= e($h['holiday_date']) ?></strong> — <?= e($h['reason']) ?></span>
            <form method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="action" value="del_holiday"><input type="hidden" name="id" value="<?= (int) $h['id'] ?>"><button class="btn btn-xs btn-outline-danger py-0 px-2">Remove</button></form>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="prx-stat-card">
      <h6 class="fw-bold mb-3">Time Slots (9 AM – 9 PM)</h6>
      <form method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="update_slots">
        <div style="max-height:420px;overflow-y:auto;">
          <table class="table table-sm small align-middle">
            <thead><tr><th>Active</th><th>Slot</th><th>Max Bookings</th></tr></thead>
            <tbody>
              <?php foreach ($slots as $s): ?>
                <tr>
                  <td><input type="checkbox" name="slot_active[<?= (int) $s['id'] ?>]" value="1" <?= $s['is_active']?'checked':'' ?>></td>
                  <td><?= e($s['slot_label']) ?></td>
                  <td><input type="number" name="max_bookings[<?= (int) $s['id'] ?>]" value="<?= (int) $s['max_bookings'] ?>" class="form-control form-control-sm" style="width:75px;"></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <button class="btn btn-sm btn-primary mt-2">Save All Slots</button>
      </form>
    </div>
  </div>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>
