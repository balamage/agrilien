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
<div class="page-head"><div><h1>Ajouter un produit</h1><p>Votre annonce sera visible sur le marché dès que vous la validez.</p></div></div>
<div class="panel narrow">
  <?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
  <?php require __DIR__ . '/../templates/product-form.php'; ?>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
