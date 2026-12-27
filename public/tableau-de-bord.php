<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/products.php';
$user = require_login();
if ($user['role'] === 'admin') {
    redirect('admin.php');
}

$isFarmer = $user['role'] === 'farmer';
$workspaceView = $isFarmer && ($_GET['view'] ?? '') === 'products' ? 'products' : 'overview';

$products = [];
if ($isFarmer) {
    $statement = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM orders o WHERE o.product_id = p.id) AS requests FROM products p WHERE p.user_id = :user_id AND p.status <> 'deleted' ORDER BY p.created_at DESC, p.id DESC");
    $statement->execute(['user_id' => $user['id']]);
    $products = $statement->fetchAll();
}
if ($workspaceView === 'overview') {
    $openOrders = member_orders($user, true);
    if ($isFarmer) {
        $statement = db()->prepare("SELECT (SELECT COUNT(*) FROM orders WHERE farmer_id = :a) AS requests, (SELECT COUNT(*) FROM orders WHERE farmer_id = :b AND status = 'completed') AS sales, (SELECT AVG(rating) FROM reviews WHERE farmer_id = :c) AS rating");
        $statement->execute(['a' => $user['id'], 'b' => $user['id'], 'c' => $user['id']]);
        $totals = $statement->fetch();
    } else {
        $statement = db()->prepare("SELECT u.id, u.name, u.location, u.profile_image, COUNT(*) AS orders FROM orders o JOIN users u ON u.id = o.farmer_id WHERE o.buyer_id = :id AND u.status = 'active' GROUP BY u.id ORDER BY MAX(o.id) DESC LIMIT 6");
        $statement->execute(['id' => $user['id']]);
        $farmers = $statement->fetchAll();
    }
}

$pageTitle = 'Mon espace — Agrilien';
$workspaceLayout = true;
require __DIR__ . '/../templates/header.php';
?>
<?php if ($workspaceView === 'products'): ?>
  <div class="page-head"><div><p class="eyebrow">Votre catalogue</p><h1>Mes <em>annonces.</em></h1><p>Un prix à jour et un stock juste attirent plus d’acheteurs.</p></div><a class="button" href="publier.php"><?= icon('plus-circle') ?>Ajouter un produit</a></div>
  <?php if (!$products): ?>
    <div class="empty"><img src="assets/images/recoltes/autres.svg" width="240" height="168" alt=""><div><h3>Votre étal est vide</h3><p>Publiez votre première récolte avec une photo, un prix et un lieu.</p><a class="button" href="publier.php">Ajouter un produit</a></div></div>
  <?php else: ?>
    <div class="listings">
      <?php foreach ($products as $product): ?>
        <article class="listing">
          <a class="product-picture thumb art-<?= category_art($product['category']) ?>" href="modifier-produit.php?id=<?= (int) $product['id'] ?>" tabindex="-1" aria-hidden="true"><?= product_picture($product) ?></a>
          <div class="listing-text">
            <h3><a href="modifier-produit.php?id=<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a> <?= badge($product['status'], product_status_label($product['status'])) ?></h3>
            <p><strong><?= e(format_price($product['price'], $product['currency'])) ?></strong> / <?= e($product['unit']) ?></p>
            <p class="muted"><?= (float) $product['quantity'] > 0 ? e(format_quantity($product['quantity'])) . ' ' . e(unit_label($product['unit'], (float) $product['quantity'])) . ' en stock' : 'Stock épuisé, l’annonce est masquée' ?>, <?= e(product_place($product)) ?></p>
          </div>
          <dl class="listing-stats"><div><dt>Vues</dt><dd><?= (int) $product['views'] ?></dd></div><div><dt>Demandes</dt><dd><?= (int) $product['requests'] ?></dd></div></dl>
          <a class="button button-quiet" href="modifier-produit.php?id=<?= (int) $product['id'] ?>"><?= icon('pencil-simple') ?>Modifier</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php elseif ($isFarmer): ?>
  <div class="page-head"><div><p class="eyebrow">Votre espace Agrilien</p><h1>Bonjour, <em><?= e($user['name']) ?>.</em></h1><p>Suivez vos annonces et faites découvrir votre récolte.<?php if ($user['verified_at']): ?> <span class="verified"><?= icon('seal-check') ?>Vérifié</span><?php endif; ?></p></div><a class="button" href="publier.php"><?= icon('plus-circle') ?>Ajouter un produit</a></div>
  <dl class="stats">
    <div><dt>Annonces en ligne</dt><dd><?= count(array_filter($products, static fn (array $product): bool => $product['status'] === 'published' && (float) $product['quantity'] > 0)) ?></dd></div>
    <div><dt>Vues</dt><dd><?= array_sum(array_column($products, 'views')) ?></dd></div>
    <div><dt>Demandes reçues</dt><dd><?= (int) $totals['requests'] ?></dd></div>
    <div><dt>Ventes livrées</dt><dd><?= (int) $totals['sales'] ?></dd></div>
    <div><dt>Note moyenne</dt><dd><?= $totals['rating'] === null ? '<small>Aucun avis</small>' : e(number_format((float) $totals['rating'], 1, ',', '')) . ' <small>sur 5</small>' ?></dd></div>
  </dl>
  <h2>Demandes en cours</h2>
  <?php if ($openOrders): ?>
    <div class="orders"><?php foreach ($openOrders as $order) { require __DIR__ . '/../templates/order-card.php'; } ?></div>
  <?php else: ?>
    <p class="quiet-note">Aucune demande à traiter. Vous recevrez une notification dès qu’un acheteur commande.</p>
  <?php endif; ?>

<?php else: ?>
  <div class="page-head"><div><p class="eyebrow">Votre espace Agrilien</p><h1>Bonjour, <em><?= e($user['name']) ?>.</em></h1><p>Suivez vos demandes et vos échanges avec les agriculteurs.</p></div></div>
  <form class="market-search panel" action="index.php#marche" method="get" role="search">
    <label><span>Produit</span><input type="search" name="q" placeholder="Haricots…"></label>
    <label><span>Ville ou territoire</span><select name="lieu"><option value="">Partout</option><?php foreach (TOWNS as $town): ?><option><?= e($town) ?></option><?php endforeach; ?></select></label>
    <button class="button" type="submit"><?= icon('magnifying-glass') ?>Chercher</button>
  </form>
  <h2>Commandes en cours</h2>
  <?php if ($openOrders): ?>
    <div class="orders"><?php foreach ($openOrders as $order) { require __DIR__ . '/../templates/order-card.php'; } ?></div>
  <?php else: ?>
    <p class="quiet-note">Aucune commande en cours.</p>
  <?php endif; ?>
  <?php if ($farmers): ?>
    <h2>Vos agriculteurs</h2>
    <ul class="people">
      <?php foreach ($farmers as $farmer): ?>
        <li><?= avatar($farmer['name'], $farmer['profile_image']) ?><div><strong><?= e($farmer['name']) ?></strong><span class="muted"><?= e($farmer['location']) ?>, <?= (int) $farmer['orders'] ?> commande<?= $farmer['orders'] > 1 ? 's' : '' ?></span></div><a class="button button-quiet" href="messages.php?avec=<?= (int) $farmer['id'] ?>"><?= icon('chat-circle-text') ?>Message</a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../templates/footer.php'; ?>
