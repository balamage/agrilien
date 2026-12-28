<?php
declare(strict_types=1);

function create_notification(int $userId, string $type, string $title, string $message, string $link): void
{
    $statement = db()->prepare('INSERT INTO notifications (user_id, type, title, message, link) VALUES (:user_id, :type, :title, :message, :link)');
    $statement->execute([
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'link' => $link,
    ]);
}

function unread_notifications(int $userId): int
{
    $statement = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND read_at IS NULL');
    $statement->execute(['user_id' => $userId]);

    return (int) $statement->fetchColumn();
}
