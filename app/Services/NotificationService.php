<?php
namespace App\Services;

use App\Core\Database;

class NotificationService
{
    public static function create(string $targetRole, string $eventType, string $title, string $message, ?string $linkUrl = null): void
    {
        try {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare("INSERT INTO notifications (target_role, event_type, title, message, link_url) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$targetRole, $eventType, $title, $message, $linkUrl]);
        } catch (\Throwable $e) {
            // Do not break primary transaction on notification failure
        }
    }

    public static function getUnread(string $userType, int $limit = 15): array
    {
        $pdo = Database::pdo();
        $roles = $userType === 'admin' ? ['all', 'admin'] : ['all', 'staff'];
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE target_role IN ($placeholders) AND is_read = 0 ORDER BY id DESC LIMIT " . (int) $limit);
        $stmt->execute($roles);
        return $stmt->fetchAll();
    }

    public static function countUnread(string $userType): int
    {
        $pdo = Database::pdo();
        $roles = $userType === 'admin' ? ['all', 'admin'] : ['all', 'staff'];
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE target_role IN ($placeholders) AND is_read = 0");
        $stmt->execute($roles);
        return (int) $stmt->fetchColumn();
    }

    public static function markRead(int $id): void
    {
        $pdo = Database::pdo();
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")->execute([$id]);
    }

    public static function markAllRead(string $userType): void
    {
        $pdo = Database::pdo();
        $roles = $userType === 'admin' ? ['all', 'admin'] : ['all', 'staff'];
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE target_role IN ($placeholders) AND is_read = 0")->execute($roles);
    }
}
