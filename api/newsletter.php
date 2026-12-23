<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Services\NotificationService;

$pdo = Database::pdo();

// Handle unsubscribe link
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['unsubscribe'])) {
    $token = trim($_GET['unsubscribe']);
    $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET is_active = 0 WHERE unsubscribe_token = ?");
    $stmt->execute([$token]);
    echo '<!DOCTYPE html><html><body style="font-family:sans-serif;text-align:center;padding:60px;"><h2>Unsubscribed</h2><p>You have been unsubscribed from centre updates.</p><a href="' . e(base_url('index.php')) . '">Return to Website</a></body></html>';
    exit;
}

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::verify()) {
    echo json_encode(['ok' => false, 'message' => 'Invalid request.']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$mobile = Validator::normalizeMobile($_POST['mobile'] ?? '');

if ($email === '' && $mobile === '') {
    echo json_encode(['ok' => false, 'message' => 'Please enter an email address or mobile number.']);
    exit;
}
if ($email !== '' && !Validator::isValidEmail($email)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid email address.']);
    exit;
}
if ($mobile !== '' && !Validator::isIndianMobile($mobile)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid 10-digit mobile number.']);
    exit;
}

$token = bin2hex(random_bytes(24));
$stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email, mobile, unsubscribe_token, is_active) VALUES (?, ?, ?, 1)");
$stmt->execute([$email ?: null, $mobile ?: null, $token]);

NotificationService::create('admin', 'newsletter_subscriber', 'New Newsletter Subscriber', ($email ?: $mobile) . ' subscribed to updates.', 'newsletter.php');
echo json_encode(['ok' => true, 'message' => 'Thank you for subscribing to our updates!']);
