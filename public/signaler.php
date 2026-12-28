<?php
require_once __DIR__ . '/../src/bootstrap.php';
$reporter = require_login();
if ($reporter['role'] === 'admin') {
    redirect('admin.php');
}

$productId = filter_var($_GET['id'] ?? $_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
$statement = db()->prepare("SELECT id, user_id, name FROM products WHERE id = :id AND status = 'published'");
$statement->execute(['id' => $productId ?: 0]);
$product = $statement->fetch();
if (!$product || (int) $product['user_id'] === (int) $reporter['id']) {
    abort(404, 'Cette annonce ne peut pas être signalée.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $reason = (string) ($_POST['reason'] ?? '');
    $details = trim((string) ($_POST['details'] ?? ''));
    if (!isset(REPORT_REASONS[$reason]) || mb_strlen($details, 'UTF-8') > 1000) {
        $error = 'Choisissez un motif et limitez les détails à 1 000 caractères.';
    } else {
        try {
            $statement = db()->prepare('INSERT INTO product_reports (product_id, reporter_id, reason, details) VALUES (:product_id, :reporter_id, :reason, :details)');
            $statement->execute([
                'product_id' => $product['id'],
                'reporter_id' => $reporter['id'],
                'reason' => $reason,
                'details' => $details ?: null,
            ]);
            $admins = db()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
            foreach ($admins as $admin) {
                create_notification((int) $admin['id'], 'report', 'Nouvel avis sur une annonce', 'Une annonce a été signalée par un membre. Consultez la modération.', 'admin.php?view=reports');
            }
            flash('success', 'Merci. Votre signalement a été transmis à l’administration.');
            redirect('produit.php?id=' . (int) $product['id']);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'Vous avez déjà signalé cette annonce. L’équipe admin en examine le contenu.';
            } else {
                throw $exception;
            }
        }
    }
}

$pageTitle = 'Signaler une annonce — Agrilien';
$workspaceLayout = true;
require __DIR__ . '/../templates/header.php';
?>
<div class="intro-layout">
  <div class="intro">
    <p class="eyebrow">Aidez à garder le marché sûr</p>
    <h1>Votre confiance<br>compte <em>ici.</em></h1>
    <p>Notre équipe examinera votre signalement. Un motif précis nous aide à agir plus rapidement.</p>
    <p class="intro-note"><?= icon('flag') ?>Annonce : <?= e($product['name']) ?></p>
  </div>
<div class="panel">
  <h2>Signaler une annonce</h2>
  <?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
    <label><span>Motif</span><select name="reason" required><option value="">Choisir</option><?php foreach (REPORT_REASONS as $value => $label): ?><option value="<?= e($value) ?>" <?= ($_POST['reason'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <label><span>Détails <small>facultatif</small></span><textarea name="details" rows="4" maxlength="1000"><?= e(is_string($_POST['details'] ?? null) ? $_POST['details'] : '') ?></textarea></label>
    <button class="button" type="submit">Envoyer le signalement</button>
  </form>
</div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
