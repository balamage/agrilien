<?php $productUrl = 'produit.php?id=' . (int) $product['id']; ?>
<article class="product">
  <a class="product-picture art-<?= category_art($product['category']) ?>" href="<?= $productUrl ?>" tabindex="-1" aria-hidden="true"><?= product_picture($product) ?><span class="product-category"><?= e($product['category']) ?></span></a>
  <div class="product-text">
    <p class="product-from"><?= icon('map-pin') ?><?= e(product_place($product)) ?></p>
    <h3><a href="<?= $productUrl ?>"><?= e($product['name']) ?></a></h3>
    <p class="product-description"><?= e($product['description']) ?></p>
    <p class="product-seller"><?= avatar($product['farmer_name'], null) ?><?= e($product['farmer_name']) ?><?php if ($product['verified_at']): ?> <span class="verified"><?= icon('seal-check') ?>Vérifié</span><?php endif; ?></p>
    <p class="product-price"><span><strong><?= e(format_price($product['price'], $product['currency'])) ?></strong> / <?= e($product['unit']) ?></span></p>
    <p class="product-stock"><?= e(format_quantity($product['quantity'])) ?> <?= e(unit_label($product['unit'], (float) $product['quantity'])) ?> en stock</p>
  </div>
</article>
