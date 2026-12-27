<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/products.php';
$user = require_role('farmer');
$error = '';
$values = array_fill_keys(PRODUCT_FIELDS, '');
$values = array_merge($values, ['currency' => 'CDF', 'unit' => 'kg', 'location' => $user['location']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$values, $error] = read_product_form(0.01);
    if ($error === '') {
        $imagePath = null;
        try {
            $imagePath = store_product_image($_FILES['photo'] ?? []);
            if (!$imagePath) {
                throw new RuntimeException('Ajoutez une photo : elle montre la qualité de votre récolte.');
            }
            $statement = db()->prepare("INSERT INTO products (user_id, name, category, description, price, currency, unit, quantity, location, place, image_path, status) VALUES (:user_id, :name, :category, :description, :price, :currency, :unit, :quantity, :location, :place, :image_path, 'published')");
            $statement->execute(['user_id' => $user['id'], 'image_path' => $imagePath, 'place' => $values['place'] ?: null] + $values);
            flash('success', 'Votre annonce est en ligne.');
            redirect('tableau-de-bord.php?view=products');
        } catch (PDOException $exception) {
            delete_product_image($imagePath);
            throw $exception;
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            delete_product_image($imagePath);
            throw $exception;
        }
    }
}

$pageTitle = 'Ajouter un produit — Agrilien';
$workspaceLayout = true;
$submitLabel = 'Mettre en ligne';
require __DIR__ . '/../templates/header.php';
?>
<div class="intro-layout">
  <div class="intro">
    <p class="eyebrow">Faites grandir votre marché</p>
    <h1>Votre récolte<br>a sa <em>place.</em></h1>
    <p>Décrivez votre produit. Dès que vous le validez, il est visible par les acheteurs du Nord-Kivu.</p>
    <p class="intro-note"><?= icon('cat-tubercules') ?>Plus la fiche est précise, plus elle attire d’acheteurs.</p>
  </div>
<div class="panel">
  <h2>Ajouter un produit</h2>
  <?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
  <?php require __DIR__ . '/../templates/product-form.php'; ?>
</div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
