<?php
require_once __DIR__ . '/../src/bootstrap.php';

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$productId) {
    abort(404, 'Produit introuvable.');
}

$statement = db()->prepare("SELECT p.*, u.name AS farmer_name, u.phone AS farmer_phone, u.profile_image AS farmer_image, u.activity AS farmer_activity, u.verified_at, (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.farmer_id = u.id) AS farmer_rating, (SELECT COUNT(*) FROM reviews r WHERE r.farmer_id = u.id) AS review_count FROM products p JOIN users u ON u.id = p.user_id WHERE p.id = :id AND p.status = 'published' AND u.status = 'active' AND p.quantity > 0");
$statement->execute(['id' => $productId]);
$product = $statement->fetch();
if (!$product) {
    abort(404, 'Ce produit n’est plus disponible.');
}

$user = current_user();
$isOwnProduct = $user && (int) $user['id'] === (int) $product['user_id'];
// one view per visit, without the farmer and the administrators
if (!$isOwnProduct && ($user['role'] ?? '') !== 'admin' && !isset($_SESSION['viewed'][$productId])) {
    db()->prepare('UPDATE products SET views = views + 1 WHERE id = :id')->execute(['id' => $productId]);
    $_SESSION['viewed'][$productId] = true;
}

$pageTitle = $product['name'] . ' — Agrilien';
$pageDescription = $product['name'] . ' à ' . $product['location'] . ', ' . format_price($product['price'], $product['currency']) . ' / ' . $product['unit'] . '.';
$statement = db()->prepare('SELECT r.rating, r.comment, u.name FROM reviews r JOIN users u ON u.id = r.buyer_id WHERE r.farmer_id = :id AND r.comment IS NOT NULL ORDER BY r.id DESC LIMIT 3');
$statement->execute(['id' => $product['user_id']]);
$reviews = $statement->fetchAll();
$buyerMessage = 'Bonjour, je vous écris au sujet de votre annonce Agrilien : ' . $product['name'] . '.';
require __DIR__ . '/../templates/header.php';
?>
<section class="detail">
  <div class="wrap">
  <a class="back" href="index.php#marche"><?= icon('arrow-left') ?>Retour au marché</a>
  <div class="detail-grid">
    <div class="detail-picture product-picture art-<?= category_art($product['category']) ?>"><?= product_picture($product, $product['name']) ?></div>
    <div class="detail-text">
      <p class="eyebrow">Produit du Nord-Kivu</p>
      <h1><?= e($product['name']) ?></h1>
      <p class="detail-price"><strong><?= e(format_price($product['price'], $product['currency'])) ?></strong> par <?= e($product['unit']) ?></p>
      <ul class="facts">
        <li><?= icon('basket') ?><?= e(format_quantity($product['quantity'])) ?> <?= e(unit_label($product['unit'], (float) $product['quantity'])) ?> en stock</li>
        <li><?= icon('map-pin') ?><?= e(product_place($product)) ?></li>
        <li><?= icon('cat-' . category_art($product['category'])) ?><?= e($product['category']) ?></li>
      </ul>
      <p class="detail-description"><?= nl2br(e($product['description'])) ?></p>

      <div class="contact">
        <?php if ($isOwnProduct): ?>
          <p>C’est votre annonce.</p><a class="button" href="modifier-produit.php?id=<?= (int) $product['id'] ?>">Modifier</a>
        <?php elseif (!$user): ?>
          <a class="button" href="commander.php?id=<?= (int) $product['id'] ?>">Commander</a>
          <a class="button button-quiet" href="messages.php?avec=<?= (int) $product['user_id'] ?>&amp;produit=<?= (int) $product['id'] ?>">Écrire à l’agriculteur</a>
          <p class="note">Un compte gratuit suffit pour commander ou contacter l’agriculteur.</p>
        <?php elseif ($user['role'] === 'buyer'): ?>
          <a class="button" href="commander.php?id=<?= (int) $product['id'] ?>">Commander</a>
          <a class="button button-quiet" href="messages.php?avec=<?= (int) $product['user_id'] ?>&amp;produit=<?= (int) $product['id'] ?>"><?= icon('chat-circle-text') ?>Message</a>
          <a class="button button-quiet" href="<?= e(whatsapp_link($product['farmer_phone'], $buyerMessage)) ?>" target="_blank" rel="noopener noreferrer"><?= icon('whatsapp-logo') ?>WhatsApp</a>
          <a class="link" href="tel:<?= e($product['farmer_phone']) ?>"><?= icon('phone') ?><?= e($product['farmer_phone']) ?></a>
        <?php else: ?>
          <p class="note">Les commandes sont réservées aux comptes acheteurs.</p>
        <?php endif; ?>
      </div>

      <div class="seller">
        <?= avatar($product['farmer_name'], $product['farmer_image']) ?>
        <div>
          <strong><?= e($product['farmer_name']) ?></strong><?php if ($product['verified_at']): ?> <span class="verified"><?= icon('seal-check') ?>Vérifié</span><?php endif; ?>
          <?php if ($product['farmer_activity']): ?><p>Cultive : <?= e($product['farmer_activity']) ?></p><?php endif; ?>
          <p><?= (int) $product['review_count'] ? icon('star') . e(number_format((float) $product['farmer_rating'], 1, ',', '')) . ' sur 5, ' . (int) $product['review_count'] . ' avis' : 'Pas encore d’avis' ?></p>
        </div>
      </div>
      <?php foreach ($reviews as $review): ?>
        <blockquote class="review"><p><?= e($review['comment']) ?></p><footer><?= e($review['name']) ?>, <?= (int) $review['rating'] ?> sur 5</footer></blockquote>
      <?php endforeach; ?>
      <?php if ($user && !$isOwnProduct && $user['role'] !== 'admin'): ?><a class="link report" href="signaler.php?id=<?= (int) $product['id'] ?>"><?= icon('flag') ?>Signaler cette annonce</a><?php endif; ?>
    </div>
  </div>
  </div>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
