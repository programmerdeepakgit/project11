<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Services\NotificationService;

header('Content-Type: application/json');
$user = Auth::user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'poll';
if ($action === 'mark_read' && !empty($_POST['id'])) {
    NotificationService::markRead((int) $_POST['id']);
    echo json_encode(['ok' => true]);
    exit;
}
if ($action === 'mark_all') {
    NotificationService::markAllRead($user['type']);
    echo json_encode(['ok' => true]);
    exit;
}

$unread = NotificationService::getUnread($user['type'], 10);
$count = NotificationService::countUnread($user['type']);
echo json_encode(['ok' => true, 'count' => $count, 'items' => $unread]);
