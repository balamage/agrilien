<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/products.php';
$user = require_login();
if ($user['role'] === 'admin') {
    redirect('admin.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    $allowed = $user['role'] === 'farmer'
        ? ['accept', 'reject']
        : ['cancel', 'complete', 'review'];
    if (!$orderId || !in_array($action, $allowed, true)) {
        abort(400, 'Action de commande invalide.');
    }

    $connection = db();
    $connection->beginTransaction();
    try {
        $ownerColumn = $user['role'] === 'farmer' ? 'farmer_id' : 'buyer_id';
        $statement = $connection->prepare("SELECT * FROM orders WHERE id = :id AND {$ownerColumn} = :user_id FOR UPDATE");
        $statement->execute(['id' => $orderId, 'user_id' => $user['id']]);
        $order = $statement->fetch();
        if (!$order) {
            throw new RuntimeException('Cette commande ne vous appartient pas ou n’existe plus.');
        }

        if ($user['role'] === 'buyer' && $action === 'review') {
            $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
            $comment = trim((string) ($_POST['comment'] ?? ''));
            if (!$rating || $rating < 1 || $rating > 5 || mb_strlen($comment, 'UTF-8') > 1000) {
                throw new RuntimeException('Choisissez une note de 1 à 5 étoiles et limitez le commentaire à 1 000 caractères.');
            }
            if ($order['status'] !== 'completed') {
                throw new RuntimeException('Vous pourrez évaluer ce vendeur après la confirmation de réception.');
            }
            $existingReview = $connection->prepare('SELECT id FROM reviews WHERE order_id = :order_id');
            $existingReview->execute(['order_id' => $orderId]);
            if ($existingReview->fetchColumn() !== false) {
                throw new RuntimeException('Vous avez déjà évalué ce vendeur pour cette commande.');
            }
            $connection->prepare('INSERT INTO reviews (order_id, buyer_id, farmer_id, rating, comment) VALUES (:order_id, :buyer_id, :farmer_id, :rating, :comment)')
                ->execute([
                    'order_id' => $orderId,
                    'buyer_id' => $user['id'],
                    'farmer_id' => $order['farmer_id'],
                    'rating' => $rating,
                    'comment' => $comment ?: null,
                ]);
            create_notification((int) $order['farmer_id'], 'review', 'Nouvel avis reçu', 'Un acheteur a évalué votre vente.', 'tableau-de-bord.php');
            $message = 'Merci pour votre avis. Il aidera les acheteurs à choisir leurs producteurs.';
        } elseif ($user['role'] === 'farmer' && $order['status'] === 'pending' && $action === 'accept') {
            $stock = $connection->prepare('SELECT quantity FROM products WHERE id = :id FOR UPDATE');
            $stock->execute(['id' => $order['product_id']]);
            $available = $stock->fetchColumn();
            if ($available === false || (float) $available < (float) $order['quantity']) {
                $connection->prepare("UPDATE orders SET status = 'rejected' WHERE id = :id")->execute(['id' => $orderId]);
                create_notification((int) $order['buyer_id'], 'order', 'Commande refusée', 'Le stock est insuffisant pour votre commande. Consultez vos commandes pour choisir un autre produit.', 'commandes.php');
                $connection->commit();
                flash('error', 'Stock insuffisant : la commande a été refusée et l’acheteur sera averti.');
                redirect('commandes.php');
            }
            $connection->prepare('UPDATE products SET quantity = quantity - :quantity WHERE id = :id')
                ->execute(['quantity' => $order['quantity'], 'id' => $order['product_id']]);
            $connection->prepare("UPDATE orders SET status = 'accepted' WHERE id = :id")->execute(['id' => $orderId]);
            $message = 'Commande acceptée. Contactez l’acheteur pour convenir du paiement et de la livraison.';
        } elseif ($user['role'] === 'farmer' && $order['status'] === 'pending' && $action === 'reject') {
            $connection->prepare("UPDATE orders SET status = 'rejected' WHERE id = :id")->execute(['id' => $orderId]);
            $message = 'Commande refusée.';
        } elseif ($user['role'] === 'buyer' && $order['status'] === 'pending' && $action === 'cancel') {
            $connection->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id")->execute(['id' => $orderId]);
            $message = 'Commande annulée.';
        } elseif ($user['role'] === 'buyer' && $order['status'] === 'accepted' && $action === 'complete') {
            $connection->prepare("UPDATE orders SET status = 'completed' WHERE id = :id")->execute(['id' => $orderId]);
            $message = 'Réception confirmée. Votre commande est terminée.';
        } else {
            throw new RuntimeException('Cette commande ne peut plus être modifiée à ce stade.');
        }

        if ($action !== 'review') {
            $recipientId = $user['role'] === 'farmer' ? (int) $order['buyer_id'] : (int) $order['farmer_id'];
            $notification = match ($action) {
                'accept' => ['Commande acceptée', 'L’agriculteur a accepté votre commande. Contactez-le pour convenir du paiement et de la livraison.'],
                'reject' => ['Commande refusée', 'L’agriculteur a refusé votre commande. Consultez le marché pour trouver un autre produit.'],
                'cancel' => ['Commande annulée', 'L’acheteur a annulé sa demande de commande.'],
                'complete' => ['Réception confirmée', 'L’acheteur a confirmé la réception. La vente est terminée.'],
            };
            create_notification($recipientId, 'order', $notification[0], $notification[1], 'commandes.php');
        }
        $connection->commit();
        flash('success', $message);
    } catch (PDOException $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        if ($action === 'review' && $exception->getCode() === '23000') {
            $reviewStatement = $connection->prepare('SELECT id FROM reviews WHERE order_id = :order_id');
            $reviewStatement->execute(['order_id' => $orderId]);
            if ($reviewStatement->fetchColumn() !== false) {
                flash('error', 'Vous avez déjà évalué ce vendeur pour cette commande.');
            } else {
                throw $exception;
            }
        } else {
            throw $exception;
        }
    } catch (RuntimeException $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        flash('error', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }

    redirect('commandes.php');
}

$isFarmer = $user['role'] === 'farmer';
$orders = member_orders($user);

$pageTitle = 'Commandes — Agrilien';
$workspaceLayout = true;
require __DIR__ . '/../templates/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Suivi des transactions</p><h1>Mes <em><?= $isFarmer ? 'demandes.' : 'commandes.' ?></em></h1><p><?= $isFarmer ? 'Quand vous acceptez, la quantité est retirée de votre stock.' : 'Confirmez la réception, puis donnez votre avis sur l’agriculteur.' ?></p></div></div>
<?php if ($orders): ?>
  <div class="orders"><?php foreach ($orders as $order) { require __DIR__ . '/../templates/order-card.php'; } ?></div>
<?php else: ?>
  <div class="empty"><img src="assets/images/recoltes/autres.svg" width="240" height="168" alt=""><div>
    <?php if ($isFarmer): ?><h3>Aucune demande pour l’instant</h3><p>Une photo claire et un prix juste aident les acheteurs à se décider.</p><a class="button" href="tableau-de-bord.php?view=products">Voir mes annonces</a>
    <?php else: ?><h3>Aucune commande</h3><p>Trouvez une récolte et choisissez la quantité dont vous avez besoin.</p><a class="button" href="index.php#marche">Voir le marché</a><?php endif; ?>
  </div></div>
<?php endif; ?>
<?php require __DIR__ . '/../templates/footer.php'; ?>
