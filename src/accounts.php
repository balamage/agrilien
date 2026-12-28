<?php
declare(strict_types=1);

/**
 * Removes a member's personal data and listings. The emptied row stays, because
 * deleting it would cascade to the orders and reviews of the other party.
 */
function delete_account(int $userId): bool
{
    $connection = db();
    $connection->beginTransaction();
    try {
        $statement = $connection->prepare("SELECT profile_image FROM users WHERE id = :id AND role <> 'admin' AND status <> 'deleted' FOR UPDATE");
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();
        if (!$user) {
            $connection->rollBack();

            return false;
        }
        $statement = $connection->prepare('SELECT image_path FROM products WHERE user_id = :id AND image_path IS NOT NULL');
        $statement->execute(['id' => $userId]);
        $photos = $statement->fetchAll(PDO::FETCH_COLUMN);

        foreach ([
            // give back the stock held by confirmed orders of a deleted buyer
            "UPDATE products p JOIN (SELECT product_id, SUM(quantity) AS held FROM orders WHERE buyer_id = :id AND status = 'accepted' GROUP BY product_id) o ON o.product_id = p.id SET p.quantity = p.quantity + o.held",
            "UPDATE orders SET buyer_phone = '', delivery_location = '', buyer_note = NULL WHERE buyer_id = :id",
            "UPDATE products SET status = 'deleted', image_path = NULL WHERE user_id = :id",
            'DELETE FROM notifications WHERE user_id = :id',
        ] as $sql) {
            $connection->prepare($sql)->execute(['id' => $userId]);
        }
        $both = ['a' => $userId, 'b' => $userId];
        $connection->prepare("UPDATE orders SET status = 'cancelled' WHERE status IN ('pending', 'accepted') AND (buyer_id = :a OR farmer_id = :b)")->execute($both);
        $connection->prepare('DELETE FROM messages WHERE sender_id = :a OR recipient_id = :b')->execute($both);
        $connection->prepare("UPDATE users SET name = 'Compte supprimé', username = :username, email = NULL, phone = '', password = '', village = NULL, activity = NULL, profile_image = NULL, verified_at = NULL, status = 'deleted' WHERE id = :id")
            ->execute(['username' => 'supprime-' . $userId, 'id' => $userId]);
        $connection->commit();
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }

    try {
        delete_profile_image($user['profile_image']);
        array_map(delete_product_image(...), $photos);
    } catch (RuntimeException $exception) {
        error_log('Agrilien account image cleanup failed: ' . $exception->getMessage());
    }

    return true;
}
