<?php
require_once __DIR__ . '/../src/bootstrap.php';
$buyer = require_role('buyer');

$productId = filter_var($_GET['id'] ?? $_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
$statement = db()->prepare("SELECT p.*, u.name AS farmer_name FROM products p JOIN users u ON u.id = p.user_id WHERE p.id = :id AND p.status = 'published' AND u.status = 'active'");
$statement->execute(['id' => $productId ?: 0]);
$product = $statement->fetch();
if (!$product || (float) $product['quantity'] <= 0) {
    abort(404, 'Ce produit n’est plus disponible à la commande.');
}

$error = '';
$values = ['quantity' => '', 'phone' => $buyer['phone'], 'delivery_location' => $buyer['location'], 'buyer_note' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $field => $default) {
        $values[$field] = trim((string) ($_POST[$field] ?? $default));
    }

    if (!is_numeric($values['quantity']) || (float) $values['quantity'] < 0.01
        || (float) $values['quantity'] > (float) $product['quantity']
        || (float) $values['quantity'] * (float) $product['price'] > 999999999999
        || $values['phone'] === '' || mb_strlen($values['phone'], 'UTF-8') > 30
        || $values['delivery_location'] === '' || mb_strlen($values['delivery_location'], 'UTF-8') > 190) {
        $error = (float) $values['quantity'] > (float) $product['quantity']
            ? 'La quantité demandée dépasse le stock disponible.'
            : 'Renseignez une quantité supérieure à zéro, un téléphone (30 caractères maximum) et un lieu de récupération ou de livraison (190 maximum).';
    } else {
        $quantity = round((float) $values['quantity'], 2);
        $unitPrice = (float) $product['price'];
        $statement = db()->prepare("INSERT INTO orders (product_id, buyer_id, farmer_id, quantity, unit_price, total_amount, currency, buyer_phone, delivery_location, buyer_note) VALUES (:product_id, :buyer_id, :farmer_id, :quantity, :unit_price, :total_amount, :currency, :buyer_phone, :delivery_location, :buyer_note)");
        $statement->execute([
            'product_id' => $product['id'],
            'buyer_id' => $buyer['id'],
            'farmer_id' => $product['user_id'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_amount' => round($quantity * $unitPrice, 2),
            'currency' => $product['currency'],
            'buyer_phone' => $values['phone'],
            'delivery_location' => $values['delivery_location'],
            'buyer_note' => $values['buyer_note'] ?: null,
        ]);
        create_notification((int) $product['user_id'], 'order', 'Nouvelle commande', 'Un acheteur a commandé un de vos produits. Acceptez ou refusez sa demande.', 'commandes.php');
        flash('success', 'Votre commande a été envoyée à l’agriculteur.');
        redirect('commandes.php');
    }
}

$pageTitle = 'Commander ' . $product['name'] . ' — Agrilien';
$workspaceLayout = true;
require __DIR__ . '/../templates/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Votre commande</p><h1>Confirmer <em>ma commande.</em></h1><p>L’agriculteur accepte ou refuse votre demande. Vous ne payez rien ici.</p></div></div>
<?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
<div class="split">
  <form method="post" class="form panel">
    <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
    <label><span>Quantité en <?= e(unit_label($product['unit'], 2)) ?> <small><?= e(format_quantity($product['quantity'])) ?> en stock</small></span><input type="number" name="quantity" value="<?= e($values['quantity']) ?>" min="0.01" max="<?= e((string) $product['quantity']) ?>" step="0.01" inputmode="decimal" data-order-quantity data-unit-price="<?= e((string) $product['price']) ?>" data-currency="<?= $product['currency'] === 'USD' ? '$' : 'FC' ?>" required></label>
    <div class="form-row">
      <label><span>Votre téléphone</span><input type="tel" name="phone" maxlength="30" value="<?= e($values['phone']) ?>" required></label>
      <label><span>Livraison ou retrait</span><input name="delivery_location" maxlength="190" value="<?= e($values['delivery_location']) ?>" required></label>
    </div>
    <label><span>Message <small>facultatif</small></span><textarea name="buyer_note" rows="3" placeholder="Date souhaitée, transport, question"><?= e($values['buyer_note']) ?></textarea></label>
    <button class="button" type="submit">Envoyer la commande</button>
  </form>
  <aside class="panel">
    <div class="product-picture art-<?= category_art($product['category']) ?>"><?= product_picture($product) ?></div>
    <h2><?= e($product['name']) ?></h2>
    <p><?= e(format_price($product['price'], $product['currency'])) ?> / <?= e($product['unit']) ?></p>
    <p class="muted"><?= e($product['farmer_name']) ?>, <?= e(product_place($product)) ?></p>
    <p class="total">Total <strong data-order-total><?= e(format_price(0, $product['currency'])) ?></strong></p>
    <p class="muted">Transport non compris. Paiement en espèces à la livraison ou par mobile money, selon votre accord.</p>
  </aside>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
