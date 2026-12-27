<?php $art = category_art($product['category']); $productUrl = 'produit.php?id=' . (int) $product['id']; ?>
<article class="product">
  <a class="product-picture art-<?= $art ?>" href="<?= $productUrl ?>" tabindex="-1" aria-hidden="true">
    <?php if ($product['image_path']): ?><img class="photo" src="<?= e($product['image_path']) ?>" alt="" loading="lazy"><?php else: ?><img src="assets/images/recoltes/<?= $art ?>.svg" width="400" height="280" alt="" loading="lazy"><?php endif; ?>
  </a>
  <div class="product-text">
    <h3><a href="<?= $productUrl ?>"><?= e($product['name']) ?></a></h3>
    <p class="product-price"><strong><?= e(format_price($product['price'])) ?></strong> / <?= e($product['unit']) ?></p>
    <p class="product-from"><?= icon('map-pin') ?><span><?= e($product['location']) ?>, chez <?= e($product['farmer_name']) ?><?php if ($product['verified_at']): ?> <span class="verified"><?= icon('seal-check') ?>Vérifié</span><?php endif; ?></span></p>
    <p class="product-stock"><?= e(format_quantity($product['quantity'])) ?> <?= e(unit_label($product['unit'], (float) $product['quantity'])) ?> en stock</p>
    <p class="product-actions">
      <a class="button" href="<?= $productUrl ?>">Voir l’annonce</a>
      <a class="link" href="<?= e(whatsapp_link($product['farmer_phone'], 'Bonjour, je vous écris au sujet de votre annonce Agrilien : ' . $product['name'] . '.')) ?>" target="_blank" rel="noopener noreferrer"><?= icon('whatsapp-logo') ?>WhatsApp</a>
    </p>
  </div>
</article>
