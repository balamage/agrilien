<?php
declare(strict_types=1);

function unread_messages(int $userId): int
{
    $statement = db()->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id = :user_id AND read_at IS NULL');
    $statement->execute(['user_id' => $userId]);

    return (int) $statement->fetchColumn();
}

/** The other person, or null if this user may not write to them. Buyers open conversations; farmers answer buyers who wrote or ordered. */
function message_partner(array $user, int $partnerId): ?array
{
    $statement = db()->prepare("SELECT id, name, role, phone, location, profile_image, verified_at FROM users WHERE id = :id AND role = :role AND status = 'active'");
    $statement->execute(['id' => $partnerId, 'role' => $user['role'] === 'farmer' ? 'buyer' : 'farmer']);
    $partner = $statement->fetch() ?: null;
    if (!$partner || $user['role'] === 'buyer') {
        return $partner;
    }
    $statement = db()->prepare('SELECT EXISTS (SELECT 1 FROM messages WHERE sender_id = :sender AND recipient_id = :recipient) OR EXISTS (SELECT 1 FROM orders WHERE buyer_id = :buyer AND farmer_id = :farmer)');
    $statement->execute(['sender' => $partnerId, 'recipient' => $user['id'], 'buyer' => $partnerId, 'farmer' => $user['id']]);

    return $statement->fetchColumn() ? $partner : null;
}

function send_message(int $senderId, int $recipientId, ?int $productId, string $body): void
{
    $statement = db()->prepare('INSERT INTO messages (sender_id, recipient_id, product_id, body) VALUES (:sender, :recipient, :product, :body)');
    $statement->execute(['sender' => $senderId, 'recipient' => $recipientId, 'product' => $productId, 'body' => $body]);

    // one unread notification per conversation is enough
    $link = 'messages.php?avec=' . $senderId;
    $statement = db()->prepare("SELECT 1 FROM notifications WHERE user_id = :user_id AND type = 'message' AND link = :link AND read_at IS NULL LIMIT 1");
    $statement->execute(['user_id' => $recipientId, 'link' => $link]);
    if (!$statement->fetchColumn()) {
        create_notification($recipientId, 'message', 'Nouveau message', 'Vous avez reçu un message. Ouvrez la conversation pour répondre.', $link);
    }
}
