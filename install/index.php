<?php
/**
 * Prakash Digital X-Ray & Ultrasound - 10-Step Installation Wizard
 */
session_start();

$rootPath = dirname(__DIR__);
$lockFile = __DIR__ . '/install.lock';
$configFile = $rootPath . '/config.php';

if (file_exists($lockFile)) {
    http_response_code(403);
    die('<!DOCTYPE html><html><head><title>Installer Locked</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light d-flex align-items-center justify-content-center vh-100"><div class="card shadow-sm p-4 text-center" style="max-width:460px"><h4 class="text-primary fw-bold">Installation Already Completed</h4><p class="text-muted mb-3">For security, the installer is locked. Remove <code>install/install.lock</code> only if you intentionally need to reinstall.</p><a href="../index.php" class="btn btn-primary">Go to Website</a></div></body></html>');
}

$step = max(1, min(10, (int) ($_GET['step'] ?? $_POST['step'] ?? 1)));
$error = '';
$success = '';

// Detect default BASE_URL
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
$detectedBaseUrl = $scheme . '://' . $host . ($dir === '' ? '' : $dir);

if (!isset($_SESSION['install'])) {
    $_SESSION['install'] = [
        'db_host' => 'localhost',
        'db_port' => '3306',
        'db_name' => '',
        'db_user' => '',
        'db_pass' => '',
        'db_tested' => false,
        'schema_imported' => false,
        'admin_login_id' => 'admin',
        'admin_name' => 'Centre Owner',
        'admin_email' => '',
        'admin_created' => false,
        'business_name' => 'Prakash Digital X-Ray & Ultrasound',
        'address' => 'Beside Kotak Mahindra Bank, Opposite Sushil Plaza, B Sector, Phulwari Sharif, Patna, Bihar 801505.',
        'opening_hours' => '9:00 AM – 9:00 PM',
        'base_url' => $detectedBaseUrl,
        'phone_primary' => '9835455204',
        'whatsapp_number' => '919835455204',
        'email_public' => '',
    ];
}
$data = &$_SESSION['install'];

function getInstallPdo(array $d): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $d['db_host'], $d['db_port'], $d['db_name']);
    return new PDO($dsn, $d['db_user'], $d['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actionStep = (int) ($_POST['action_step'] ?? $step);

    if ($actionStep === 3) {
        $data['db_host'] = trim($_POST['db_host'] ?? 'localhost');
        $data['db_port'] = trim($_POST['db_port'] ?? '3306');
        $data['db_name'] = trim($_POST['db_name'] ?? '');
        $data['db_user'] = trim($_POST['db_user'] ?? '');
        $data['db_pass'] = (string) ($_POST['db_pass'] ?? '');
        $data['db_tested'] = false;
        header('Location: index.php?step=4');
        exit;
    }

    if ($actionStep === 4) {
        try {
            getInstallPdo($data);
            $data['db_tested'] = true;
            $success = 'Database connection successful!';
        } catch (Throwable $e) {
            $data['db_tested'] = false;
            $error = 'Connection failed: ' . $e->getMessage();
        }
    }

    if ($actionStep === 5) {
        try {
            $pdo = getInstallPdo($data);
            $sql = file_get_contents($rootPath . '/DATABASE_SCHEMA.sql');
            // Strip single-line SQL comments before splitting statements
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            $statements = array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $sql)));
            foreach ($statements as $stmt) {
                if ($stmt !== '') {
                    $pdo->exec($stmt);
                }
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            $data['schema_imported'] = true;
            $success = 'All database tables and initial seed records created successfully!';
        } catch (Throwable $e) {
            $error = 'Schema import error: ' . $e->getMessage();
        }
    }

    if ($actionStep === 6) {
        $loginId = trim($_POST['admin_login_id'] ?? '');
        $fullName = trim($_POST['admin_name'] ?? '');
        $email = trim($_POST['admin_email'] ?? '');
        $pass = (string) ($_POST['admin_password'] ?? '');
        $confirm = (string) ($_POST['admin_password_confirm'] ?? '');

        if ($loginId === '' || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid Login ID, Full Name, and Email.';
        } elseif (strlen($pass) < 8 || $pass !== $confirm) {
            $error = 'Password must be at least 8 characters and match confirmation.';
        } else {
            try {
                $pdo = getInstallPdo($data);
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $chk = $pdo->prepare("SELECT id FROM admins WHERE login_id = ?");
                $chk->execute([$loginId]);
                if ($chk->fetchColumn()) {
                    $pdo->prepare("UPDATE admins SET full_name = ?, email = ?, password_hash = ?, is_active = 1 WHERE login_id = ?")
                        ->execute([$fullName, $email, $hash, $loginId]);
                } else {
                    $pdo->prepare("INSERT INTO admins (role_id, login_id, full_name, email, password_hash, is_active) VALUES (1, ?, ?, ?, ?, 1)")
                        ->execute([$loginId, $fullName, $email, $hash]);
                }
                $data['admin_login_id'] = $loginId;
                $data['admin_name'] = $fullName;
                $data['admin_email'] = $email;
                $data['admin_created'] = true;
                header('Location: index.php?step=7');
                exit;
            } catch (Throwable $e) {
                $error = 'Could not create administrator: ' . $e->getMessage();
            }
        }
    }

    if ($actionStep === 7) {
        $data['business_name'] = trim($_POST['business_name'] ?? $data['business_name']);
        $data['address'] = trim($_POST['address'] ?? $data['address']);
        $data['opening_hours'] = trim($_POST['opening_hours'] ?? $data['opening_hours']);
        header('Location: index.php?step=8');
        exit;
    }

    if ($actionStep === 8) {
        $data['base_url'] = rtrim(trim($_POST['base_url'] ?? $detectedBaseUrl), '/');
        header('Location: index.php?step=9');
        exit;
    }

    if ($actionStep === 9) {
        $data['phone_primary'] = trim($_POST['phone_primary'] ?? '9835455204');
        $data['whatsapp_number'] = trim($_POST['whatsapp_number'] ?? '919835455204');
        $data['email_public'] = trim($_POST['email_public'] ?? '');

        try {
            $pdo = getInstallPdo($data);
            $upd = $pdo->prepare("INSERT INTO website_settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'contact') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            foreach ([
                'business_name' => $data['business_name'],
                'address' => $data['address'],
                'opening_hours' => $data['opening_hours'],
                'phone_primary' => $data['phone_primary'],
                'phone_secondary' => $data['phone_primary'],
                'whatsapp_number' => $data['whatsapp_number'],
                'email_public' => $data['email_public'],
            ] as $k => $v) {
                $upd->execute([$k, $v]);
            }

            // Write config.php
            $cfgExport = var_export([
                'app_name' => $data['business_name'],
                'base_url' => $data['base_url'],
                'timezone' => 'Asia/Kolkata',
                'debug' => false,
                'db' => [
                    'host' => $data['db_host'],
                    'port' => $data['db_port'],
                    'name' => $data['db_name'],
                    'user' => $data['db_user'],
                    'pass' => $data['db_pass'],
                    'charset' => 'utf8mb4',
                ],
                'security' => [
                    'session_name' => 'PRX_SESSID',
                    'session_lifetime' => 7200,
                    'max_login_attempts' => 5,
                    'lockout_minutes' => 15,
                    'report_max_attempts' => 5,
                    'report_lockout_minutes' => 15,
                ],
                'uploads' => ['max_size_bytes' => 5 * 1024 * 1024],
            ], true);
            file_put_contents($configFile, "<?php\nreturn " . $cfgExport . ";\n");
            file_put_contents($lockFile, "Installed on " . date('c') . "\n");
            header('Location: index.php?step=10');
            exit;
        } catch (Throwable $e) {
            $error = 'Finalization failed: ' . $e->getMessage();
        }
    }
}

$stepsList = [
    1 => 'Welcome',
    2 => 'Environment Check',
    3 => 'Database Config',
    4 => 'Connection Test',
    5 => 'Create Tables',
    6 => 'Initial Admin',
    7 => 'Centre Details',
    8 => 'BASE_URL',
    9 => 'Contact Info',
    10 => 'Finish',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Installation Wizard — Prakash Digital X-Ray &amp; Ultrasound</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background: #F7FAFD; color: #18324B; font-family: 'Segoe UI', system-ui, sans-serif; }
  .wizard-card { border: 1px solid #DCE8F5; border-radius: 18px; box-shadow: 0 12px 32px rgba(16,59,101,0.08); overflow: hidden; }
  .wizard-header { background: linear-gradient(135deg, #103B65, #1769AA, #2589D8); color: #fff; }
  .step-pill { font-size: 12px; padding: 6px 10px; border-radius: 999px; background: #EAF5FF; color: #6B7C8F; }
  .step-pill.active { background: #1769AA; color: #fff; font-weight: 600; }
  .step-pill.done { background: #16865B; color: #fff; }
</style>
</head>
<body class="py-4">
<div class="container" style="max-width: 860px;">
  <div class="wizard-card bg-white">
    <div class="wizard-header p-4">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h4 class="mb-1 fw-bold">Prakash Digital X-Ray &amp; Ultrasound</h4>
          <p class="mb-0 small opacity-75">Diagnostic Centre ERP &amp; Website Installation Wizard (Step <?= $step ?> of 10)</p>
        </div>
        <span class="badge bg-light text-primary px-3 py-2 rounded-pill">PHP <?= PHP_VERSION ?></span>
      </div>
    </div>

    <div class="p-3 border-bottom bg-light d-flex flex-wrap gap-2">
      <?php foreach ($stepsList as $num => $label): ?>
        <span class="step-pill <?= $num === $step ? 'active' : ($num < $step ? 'done' : '') ?>"><?= $num ?>. <?= htmlspecialchars($label) ?></span>
      <?php endforeach; ?>
    </div>

    <div class="p-4">
      <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

      <?php if ($step === 1): ?>
        <h5 class="fw-bold text-primary">1. Welcome to the Setup Wizard</h5>
        <p>This wizard configures your MySQL database, creates all 38 tables, sets up your initial Administrator account, and locks the installer for production security on InfinityFree or any PHP 8+ host.</p>
        <a href="?step=2" class="btn btn-primary px-4">Start Environment Check &rarr;</a>

      <?php elseif ($step === 2): ?>
        <?php
          $checks = [
              ['PHP Version >= 8.0', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION],
              ['PDO MySQL Extension', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'Loaded' : 'Missing'],
              ['Fileinfo Extension', extension_loaded('fileinfo'), extension_loaded('fileinfo') ? 'Loaded' : 'Missing'],
              ['OpenSSL Extension (Gmail SMTP)', extension_loaded('openssl'), extension_loaded('openssl') ? 'Loaded' : 'Missing'],
              ['Root Writable (config.php)', is_writable($rootPath), is_writable($rootPath) ? 'Writable' : 'Not Writable'],
              ['Storage Writable', is_writable($rootPath . '/storage'), is_writable($rootPath . '/storage') ? 'Writable' : 'Not Writable'],
          ];
          $allOk = !in_array(false, array_column($checks, 1), true);
        ?>
        <h5 class="fw-bold text-primary mb-3">2. Environment Compatibility Check</h5>
        <table class="table table-bordered">
          <?php foreach ($checks as [$name, $ok, $val]): ?>
            <tr>
              <td><?= htmlspecialchars($name) ?></td>
              <td><?= htmlspecialchars($val) ?></td>
              <td><span class="badge <?= $ok ? 'bg-success' : 'bg-danger' ?>"><?= $ok ? 'PASS' : 'FAIL' ?></span></td>
            </tr>
          <?php endforeach; ?>
        </table>
        <a href="?step=1" class="btn btn-outline-secondary">Back</a>
        <?php if ($allOk): ?>
          <a href="?step=3" class="btn btn-primary px-4">Continue to Database Config &rarr;</a>
        <?php endif; ?>

      <?php elseif ($step === 3): ?>
        <h5 class="fw-bold text-primary mb-3">3. Database Configuration</h5>
        <form method="post">
          <input type="hidden" name="action_step" value="3">
          <div class="row g-3">
            <div class="col-md-8"><label class="form-label">MySQL Hostname</label><input class="form-control" name="db_host" value="<?= htmlspecialchars($data['db_host']) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Port</label><input class="form-control" name="db_port" value="<?= htmlspecialchars($data['db_port']) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Database Name</label><input class="form-control" name="db_name" value="<?= htmlspecialchars($data['db_name']) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Database Username</label><input class="form-control" name="db_user" value="<?= htmlspecialchars($data['db_user']) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Database Password</label><input type="password" class="form-control" name="db_pass" value="<?= htmlspecialchars($data['db_pass']) ?>"></div>
          </div>
          <div class="mt-4 d-flex gap-2">
            <a href="?step=2" class="btn btn-outline-secondary">Back</a>
            <button class="btn btn-primary px-4">Save &amp; Test Connection &rarr;</button>
          </div>
        </form>

      <?php elseif ($step === 4): ?>
        <h5 class="fw-bold text-primary mb-3">4. Database Connection Test</h5>
        <p>Host: <strong><?= htmlspecialchars($data['db_host']) ?></strong> | Database: <strong><?= htmlspecialchars($data['db_name']) ?></strong></p>
        <form method="post" class="d-flex gap-2">
          <input type="hidden" name="action_step" value="4">
          <a href="?step=3" class="btn btn-outline-secondary">Edit DB Details</a>
          <button class="btn btn-info text-white">Test Connection</button>
          <?php if ($data['db_tested']): ?>
            <a href="?step=5" class="btn btn-success px-4">Next: Create Tables &rarr;</a>
          <?php endif; ?>
        </form>

      <?php elseif ($step === 5): ?>
        <h5 class="fw-bold text-primary mb-3">5. Create Database Tables &amp; Seed Data</h5>
        <p>This imports <code>DATABASE_SCHEMA.sql</code> (38 tables, roles, permissions, 4 unpublished sample doctors, and service categories).</p>
        <form method="post" class="d-flex gap-2">
          <input type="hidden" name="action_step" value="5">
          <button class="btn btn-primary">Import Schema Now</button>
          <?php if ($data['schema_imported']): ?>
            <a href="?step=6" class="btn btn-success px-4">Next: Create Admin &rarr;</a>
          <?php endif; ?>
        </form>

      <?php elseif ($step === 6): ?>
        <h5 class="fw-bold text-primary mb-3">6. Create Initial Administrator</h5>
        <form method="post">
          <input type="hidden" name="action_step" value="6">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Admin Login ID</label><input class="form-control" name="admin_login_id" value="<?= htmlspecialchars($data['admin_login_id']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Full Name</label><input class="form-control" name="admin_name" value="<?= htmlspecialchars($data['admin_name']) ?>" required></div>
            <div class="col-md-12"><label class="form-label">Admin Email</label><input type="email" class="form-control" name="admin_email" value="<?= htmlspecialchars($data['admin_email']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Password (min 8 chars)</label><input type="password" class="form-control" name="admin_password" required minlength="8"></div>
            <div class="col-md-6"><label class="form-label">Confirm Password</label><input type="password" class="form-control" name="admin_password_confirm" required minlength="8"></div>
          </div>
          <div class="mt-4"><button class="btn btn-primary px-4">Create Admin &amp; Continue &rarr;</button></div>
        </form>

      <?php elseif ($step === 7): ?>
        <h5 class="fw-bold text-primary mb-3">7. Configure Centre Details</h5>
        <form method="post">
          <input type="hidden" name="action_step" value="7">
          <div class="mb-3"><label class="form-label">Business Name</label><input class="form-control" name="business_name" value="<?= htmlspecialchars($data['business_name']) ?>" required></div>
          <div class="mb-3"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2" required><?= htmlspecialchars($data['address']) ?></textarea></div>
          <div class="mb-3"><label class="form-label">Opening Hours</label><input class="form-control" name="opening_hours" value="<?= htmlspecialchars($data['opening_hours']) ?>" required></div>
          <button class="btn btn-primary px-4">Next: BASE_URL &rarr;</button>
        </form>

      <?php elseif ($step === 8): ?>
        <h5 class="fw-bold text-primary mb-3">8. Configure BASE_URL</h5>
        <p class="small text-muted">Supports root domains or subdirectories (e.g. <code>https://example.com/prakash</code>) without trailing slash.</p>
        <form method="post">
          <input type="hidden" name="action_step" value="8">
          <div class="mb-3"><label class="form-label">BASE_URL</label><input class="form-control" name="base_url" value="<?= htmlspecialchars($data['base_url']) ?>" required></div>
          <button class="btn btn-primary px-4">Next: Contact Info &rarr;</button>
        </form>

      <?php elseif ($step === 9): ?>
        <h5 class="fw-bold text-primary mb-3">9. Initial Contact Information &amp; Finish</h5>
        <form method="post">
          <input type="hidden" name="action_step" value="9">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Primary Phone</label><input class="form-control" name="phone_primary" value="<?= htmlspecialchars($data['phone_primary']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">WhatsApp Number (with 91)</label><input class="form-control" name="whatsapp_number" value="<?= htmlspecialchars($data['whatsapp_number']) ?>" required></div>
            <div class="col-md-12"><label class="form-label">Public Email (Optional)</label><input type="email" class="form-control" name="email_public" value="<?= htmlspecialchars($data['email_public']) ?>"></div>
          </div>
          <div class="mt-4"><button class="btn btn-success px-4">Save Configuration &amp; Lock Installer &rarr;</button></div>
        </form>

      <?php elseif ($step === 10): ?>
        <div class="text-center py-3">
          <h4 class="text-success fw-bold mb-2">10. Installation Complete!</h4>
          <p class="text-muted">Your <code>config.php</code> has been generated and <code>install/install.lock</code> is active.</p>
          <div class="d-flex justify-content-center gap-3 mt-4 flex-wrap">
            <a href="../index.php" class="btn btn-primary px-4">Open Public Website</a>
            <a href="../admin/login.php" class="btn btn-outline-primary px-4">Open Admin Dashboard</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
