<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

$type = $_GET['type'] ?? 'report';
$id = (int) ($_GET['id'] ?? 0);
$pdo = Database::pdo();
$user = Auth::user();

if ($type === 'report') {
    $stmt = $pdo->prepare("SELECT r.*, a.appointment_number FROM reports r JOIN appointments a ON a.id = r.appointment_id WHERE r.id = ? LIMIT 1");
    $stmt->execute([$id]);
    $rep = $stmt->fetch();
    if (!$rep || empty($rep['file_path'])) {
        http_response_code(404);
        die('Report file not found.');
    }

    $authorized = false;
    if ($user) {
        $authorized = true;
    } elseif (!empty($_SESSION['report_auth']) && $_SESSION['report_auth']['expires'] >= time() && (int) $_SESSION['report_auth']['appointment_id'] === (int) $rep['appointment_id']) {
        $authorized = true;
    }

    if (!$authorized) {
        http_response_code(403);
        die('Unauthorized access to private medical report.');
    }

    $path = STORAGE_PATH . '/reports/' . basename($rep['file_path']);
    if (!is_file($path)) {
        http_response_code(404);
        die('File missing on server.');
    }

    $pdo->prepare("INSERT INTO report_access_logs (appointment_id, appointment_number, ip_address, action, user_agent) VALUES (?, ?, ?, 'download_pdf', ?)")
        ->execute([$rep['appointment_id'], $rep['appointment_number'], client_ip(), substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250)]);

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $rep['appointment_number'] . '-Report.pdf"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

if ($type === 'payment_proof') {
    if (!$user) {
        http_response_code(403);
        die('Forbidden');
    }
    $stmt = $pdo->prepare("SELECT screenshot_file FROM payment_submissions WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $file = $stmt->fetchColumn();
    $path = STORAGE_PATH . '/payments/' . basename((string) $file);
    if (!$file || !is_file($path)) {
        http_response_code(404);
        die('Screenshot not found.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    header('Content-Type: ' . $finfo->file($path));
    readfile($path);
    exit;
}

if ($type === 'prescription') {
    if (!$user) {
        http_response_code(403);
        die('Forbidden');
    }
    $stmt = $pdo->prepare("SELECT prescription_file FROM appointments WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $file = $stmt->fetchColumn();
    $path = STORAGE_PATH . '/prescriptions/' . basename((string) $file);
    if (!$file || !is_file($path)) {
        http_response_code(404);
        die('Prescription not found.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    header('Content-Type: ' . $finfo->file($path));
    readfile($path);
    exit;
}

http_response_code(400);
die('Invalid download type.');
