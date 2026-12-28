<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/products.php';
$farmer = require_role('farmer');
$productId = filter_var($_GET['id'] ?? $_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
$statement = db()->prepare("SELECT * FROM products WHERE id = :id AND user_id = :user_id AND status <> 'deleted'");
$statement->execute(['id' => $productId ?: 0, 'user_id' => $farmer['id']]);
$product = $statement->fetch();
if (!$product) {
    abort(404, 'Cette annonce n’existe pas dans votre espace.');
}

$error = '';
$values = $product;
// 1800 rather than 1800.00 in the form
$values['price'] = (float) $product['price'];
$values['quantity'] = (float) $product['quantity'];
$availability = ['published' => 'Disponible', 'paused' => 'Indisponible', 'sold' => 'Vendu'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'update');
    if (isset($availability[$action], $availability[$product['status']])) {
        if ($action === 'published' && (float) $product['quantity'] <= 0) {
            $error = 'Ajoutez du stock avant de remettre ce produit en ligne.';
        } else {
            $statement = db()->prepare('UPDATE products SET status = :status WHERE id = :id');
            $statement->execute(['status' => $action, 'id' => $product['id']]);
            flash('success', $action === 'published' ? 'Votre annonce est de nouveau en ligne.' : 'Votre annonce n’est plus visible sur le marché.');
            redirect('tableau-de-bord.php?view=products');
        }
    } elseif ($action === 'delete') {
        // the row stays for the orders that refer to it
        $statement = db()->prepare("UPDATE products SET status = 'deleted', image_path = NULL WHERE id = :id");
        $statement->execute(['id' => $product['id']]);
        try {
            delete_product_image($product['image_path']);
        } catch (RuntimeException $exception) {
            error_log('Agrilien product image cleanup failed: ' . $exception->getMessage());
        }
        flash('success', 'Annonce supprimée.');
        redirect('tableau-de-bord.php?view=products');
    } elseif ($action === 'update') {
        [$values, $error] = read_product_form(0);
        if ($error === '') {
            $newImage = null;
            try {
                $newImage = store_product_image($_FILES['photo'] ?? []);
                $status = $product['status'] === 'rejected' ? 'pending' : $product['status'];
                $statement = db()->prepare('UPDATE products SET name = :name, category = :category, description = :description, price = :price, currency = :currency, unit = :unit, quantity = :quantity, location = :location, place = :place, image_path = COALESCE(:image_path, image_path), status = :status WHERE id = :id');
                $statement->execute(['image_path' => $newImage, 'status' => $status, 'id' => $product['id'], 'place' => $values['place'] ?: null] + $values);
                if ($newImage) {
                    try {
                        delete_product_image($product['image_path']);
                    } catch (RuntimeException $exception) {
                        error_log('Agrilien product image cleanup failed: ' . $exception->getMessage());
                    }
                }
                flash('success', $status === 'pending' ? 'Annonce modifiée. L’administration va la revoir.' : 'Votre annonce a été mise à jour.');
                redirect('tableau-de-bord.php?view=products');
            } catch (PDOException $exception) {
                delete_product_image($newImage);
                throw $exception;
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            } catch (Throwable $exception) {
                delete_product_image($newImage);
                throw $exception;
            }
        }
    } else {
        abort(400, 'Action de gestion invalide.');
    }
}

$pageTitle = 'Modifier une annonce — Agrilien';
$workspaceLayout = true;
$submitLabel = 'Enregistrer';
require __DIR__ . '/../templates/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Gardez votre annonce à jour</p><h1><?= e($product['name']) ?></h1><p><?= badge($product['status'], product_status_label($product['status'])) ?></p></div></div>
<?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
<div class="split">
  <div class="panel"><?php require __DIR__ . '/../templates/product-form.php'; ?></div>
  <aside class="panel">
    <div class="product-picture art-<?= category_art($product['category']) ?>"><?= product_picture($product, 'Photo actuelle') ?></div>
    <?php if (isset($availability[$product['status']])): ?>
      <h2>Disponibilité</h2>
      <div class="actions">
        <?php foreach ($availability as $status => $label): if ($status !== $product['status']): ?><?= post_button('Marquer « ' . $label . ' »', ['product_id' => $product['id'], 'action' => $status]) ?><?php endif; endforeach; ?>
      </div>
    <?php endif; ?>
    <h2>Supprimer</h2>
    <p class="muted">Vos commandes passées restent dans l’historique.</p>
    <?= post_button('Supprimer l’annonce', ['product_id' => $product['id'], 'action' => 'delete'], 'button button-danger', 'Supprimer définitivement cette annonce ?') ?>
  </aside>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
