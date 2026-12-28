<?php // Needs $values and $submitLabel; $product when editing. ?>
<form method="post" enctype="multipart/form-data" class="form">
  <?= csrf_field() ?>
  <?php if (isset($product)): ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><input type="hidden" name="action" value="update"><?php endif; ?>
  <label><span>Nom du produit</span><input name="name" value="<?= e($values['name']) ?>" maxlength="140" placeholder="Haricots rouges" required></label>
  <label><span>Photo <small><?= isset($product) ? 'laissez vide pour garder l’actuelle' : 'JPG, PNG ou WebP, 5 Mo maximum' ?></small></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" <?= isset($product) ? '' : 'required' ?>></label>
  <div class="form-row form-row-3">
    <label><span>Prix</span><input type="number" name="price" value="<?= e((string) $values['price']) ?>" min="0.01" step="any" inputmode="decimal" required></label>
    <label><span>Monnaie</span><select name="currency"><?php foreach (CURRENCIES as $code => $label): ?><option value="<?= $code ?>" <?= $values['currency'] === $code ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <label><span>Unité</span><select name="unit"><?php foreach (PRODUCT_UNITS as $unit): ?><option <?= $values['unit'] === $unit ? 'selected' : '' ?>><?= e($unit) ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="form-row">
    <label><span>Quantité en stock</span><input type="number" name="quantity" value="<?= e((string) $values['quantity']) ?>" min="<?= isset($product) ? '0' : '0.01' ?>" step="0.01" inputmode="decimal" required></label>
    <label><span>Catégorie</span><select name="category" required><option value="">Choisir</option><?php foreach (product_categories() as $name => $art): ?><option <?= $values['category'] === $name ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="form-row">
    <label><span>Ville ou territoire</span><select name="location" required><option value="">Choisir</option><?php foreach (TOWNS as $town): ?><option <?= $values['location'] === $town ? 'selected' : '' ?>><?= e($town) ?></option><?php endforeach; ?></select></label>
    <label><span>Lieu exact <small>village, marché ou dépôt</small></span><input name="place" maxlength="120" value="<?= e($values['place'] ?? '') ?>"></label>
  </div>
  <label><span>Description</span><textarea name="description" rows="4" placeholder="Variété, date de récolte, tri, emballage" required><?= e($values['description']) ?></textarea></label>
  <button class="button" type="submit"><?= $submitLabel ?></button>
</form>
