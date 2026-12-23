<?php
require_once __DIR__ . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Services\ReceiptService;

$apptNo = trim($_GET['appt'] ?? '');
$pin = trim($_GET['pin'] ?? '');
$pdo = Database::pdo();

$user = Auth::user();
if ($user) {
    $stmt = $pdo->prepare("SELECT id, appointment_number FROM appointments WHERE appointment_number = ? LIMIT 1");
    $stmt->execute([$apptNo]);
} else {
    $stmt = $pdo->prepare("SELECT id, appointment_number FROM appointments WHERE appointment_number = ? AND report_access_pin = ? LIMIT 1");
    $stmt->execute([$apptNo, $pin]);
}
$appt = $stmt->fetch();
if (!$appt) {
    http_response_code(403);
    die('Unauthorized receipt access.');
}

$path = ReceiptService::getLatestPath((int) $appt['id']);
if (!$path || !is_file($path)) {
    http_response_code(404);
    die('Receipt file not found.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $appt['appointment_number'] . '-Receipt.pdf"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
