<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/accounts.php';
require_once __DIR__ . '/../src/backup.php';
$admin = require_role('admin');
$adminViews = ['overview', 'approvals', 'publications', 'orders', 'accounts', 'categories', 'reports', 'activity', 'backup'];
$requestedView = $_GET['view'] ?? 'overview';
$workspaceView = in_array($requestedView, $adminViews, true) ? $requestedView : 'overview';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'backup') {
        try {
            flash('success', 'Sauvegarde créée : ' . create_database_backup());
        } catch (Throwable $exception) {
            error_log('Agrilien database backup failed: ' . $exception->getMessage());
            flash('error', 'La sauvegarde a échoué. Vérifiez que le dossier de sauvegarde est accessible et dispose d’espace libre.');
        }
        redirect('admin.php?view=backup');
    }

    if ($action === 'save_category') {
        $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $art = is_string($_POST['art'] ?? null) ? $_POST['art'] : '';
        if ($name === '' || mb_strlen($name, 'UTF-8') > 60 || !isset(CATEGORY_ART[$art])) {
            flash('error', 'Donnez un nom de 60 caractères maximum et choisissez un dessin.');
            redirect('admin.php?view=categories');
        }
        $connection = db();
        $connection->beginTransaction();
        try {
            if ($categoryId) {
                $statement = $connection->prepare('SELECT name FROM categories WHERE id = :id FOR UPDATE');
                $statement->execute(['id' => $categoryId]);
                $oldName = $statement->fetchColumn();
                $connection->prepare('UPDATE categories SET name = :name, art = :art WHERE id = :id')->execute(['name' => $name, 'art' => $art, 'id' => $categoryId]);
                // listings store the category by name
                $connection->prepare('UPDATE products SET category = :name WHERE category = :old_name')->execute(['name' => $name, 'old_name' => $oldName]);
            } else {
                $connection->prepare('INSERT INTO categories (name, art) VALUES (:name, :art)')->execute(['name' => $name, 'art' => $art]);
            }
            $connection->commit();
            flash('success', $categoryId ? 'Catégorie modifiée.' : 'Catégorie ajoutée.');
        } catch (PDOException $exception) {
            $connection->rollBack();
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            flash('error', 'Cette catégorie existe déjà.');
        }
        redirect('admin.php?view=categories');
    }

    if (isset($_POST['user_id'])) {
        $userId = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);
        if (!$userId || $userId === (int) $admin['id']) {
            abort(400, 'Action sur le compte invalide.');
        }
        if ($action === 'delete_account') {
            $done = delete_account($userId);
        } else {
            $sql = [
                'suspend' => "UPDATE users SET status = 'suspended' WHERE id = :id AND role <> 'admin' AND status = 'active'",
                'restore' => "UPDATE users SET status = 'active' WHERE id = :id AND role <> 'admin' AND status = 'suspended'",
                'verify' => "UPDATE users SET verified_at = CURRENT_TIMESTAMP WHERE id = :id AND role = 'farmer' AND status = 'active'",
                'unverify' => "UPDATE users SET verified_at = NULL WHERE id = :id AND role = 'farmer' AND status = 'active'",
            ][$action] ?? abort(400, 'Action sur le compte invalide.');
            $statement = db()->prepare($sql);
            $statement->execute(['id' => $userId]);
            $done = $statement->rowCount() > 0;
        }
        if (!$done) {
            flash('error', 'Ce compte a changé entre-temps. Vérifiez son état.');
            redirect('admin.php?view=accounts');
        }
        if ($action === 'verify') {
            create_notification($userId, 'account', 'Compte vérifié', 'Le badge « Vérifié » apparaît maintenant sur vos annonces.', 'tableau-de-bord.php');
        }
        flash('success', ['suspend' => 'Compte désactivé.', 'restore' => 'Compte réactivé.', 'verify' => 'Agriculteur vérifié.', 'unverify' => 'Badge retiré.', 'delete_account' => 'Compte supprimé.'][$action]);
        redirect('admin.php?view=accounts');
    }

    if (isset($_POST['report_id'])) {
        $reportId = filter_var($_POST['report_id'], FILTER_VALIDATE_INT);
        if (!$reportId || !in_array($action, ['resolve_report', 'dismiss_report'], true)) {
            abort(400, 'Action de signalement invalide.');
        }
        $status = $action === 'resolve_report' ? 'resolved' : 'dismissed';
        $statement = db()->prepare("SELECT reporter_id FROM product_reports WHERE id = :id AND status = 'open'");
        $statement->execute(['id' => $reportId]);
        $reporterId = $statement->fetchColumn();
        if ($reporterId === false) {
            flash('error', 'Ce signalement a déjà été traité.');
            redirect('admin.php?view=reports');
        }
        $statement = db()->prepare("UPDATE product_reports SET status = :status WHERE id = :id AND status = 'open'");
        $statement->execute(['status' => $status, 'id' => $reportId]);
        create_notification((int) $reporterId, 'report', 'Signalement examiné', $status === 'resolved' ? 'Merci : l’équipe a pris en charge votre signalement.' : 'L’équipe a examiné le signalement. L’annonce reste en ligne.', 'notifications.php');
        flash('success', $status === 'resolved' ? 'Signalement traité.' : 'Signalement classé sans suite.');
        redirect('admin.php?view=reports');
    }

    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$productId || !in_array($action, ['publish', 'reject', 'delete'], true)) {
        abort(400, 'Action invalide.');
    }
    $fromStatus = $action === 'delete' ? "('published', 'paused', 'sold')" : "('pending')";
    $statement = db()->prepare("SELECT user_id, name, image_path FROM products WHERE id = :id AND status IN {$fromStatus}");
    $statement->execute(['id' => $productId]);
    $product = $statement->fetch();
    $returnTo = in_array($workspaceView, ['approvals', 'publications', 'reports'], true) ? $workspaceView : ($action === 'delete' ? 'publications' : 'approvals');
    if (!$product) {
        flash('error', 'Cette annonce a changé entre-temps.');
        redirect('admin.php?view=' . $returnTo);
    }
    $statement = db()->prepare("UPDATE products SET status = :status" . ($action === 'delete' ? ', image_path = NULL' : '') . " WHERE id = :id AND status IN {$fromStatus}");
    $statement->execute(['status' => $action === 'publish' ? 'published' : 'rejected', 'id' => $productId]);
    if ($action === 'delete') {
        try {
            delete_product_image($product['image_path']);
        } catch (RuntimeException $exception) {
            error_log('Agrilien product image cleanup failed: ' . $exception->getMessage());
        }
    }
    create_notification((int) $product['user_id'], 'moderation', $action === 'publish' ? 'Annonce en ligne' : 'Annonce retirée',
        '« ' . $product['name'] . ' »' . ($action === 'publish' ? ' est visible sur le marché.' : ' a été retirée par l’administration. Corrigez-la pour demander une nouvelle vérification.'), 'tableau-de-bord.php?view=products');
    flash('success', $action === 'publish' ? 'Annonce remise en ligne.' : 'Annonce retirée du marché.');
    redirect('admin.php?view=' . $returnTo);
}

$query = static fn (string $sql): array => db()->query($sql)->fetchAll();
$value = static fn (string $sql): mixed => db()->query($sql)->fetchColumn();
$search = $workspaceView === 'accounts' && is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$productRows = "SELECT p.*, u.name AS farmer_name FROM products p JOIN users u ON u.id = p.user_id WHERE ";

switch ($workspaceView) {
    case 'overview':
        $stats = [
            'Agriculteurs' => $value("SELECT COUNT(*) FROM users WHERE role = 'farmer' AND status <> 'deleted'"),
            'Acheteurs' => $value("SELECT COUNT(*) FROM users WHERE role = 'buyer' AND status <> 'deleted'"),
            'Annonces en ligne' => $value("SELECT COUNT(*) FROM products WHERE status = 'published'"),
            'Commandes' => $value('SELECT COUNT(*) FROM orders'),
        ];
        $pendingCount = (int) $value("SELECT COUNT(*) FROM products WHERE status = 'pending'");
        $reportCount = (int) $value("SELECT COUNT(*) FROM product_reports WHERE status = 'open'");
        $topProducts = $query('SELECT p.name, p.category, u.name AS farmer_name, COUNT(*) AS requests FROM orders o JOIN products p ON p.id = o.product_id JOIN users u ON u.id = p.user_id GROUP BY p.id ORDER BY requests DESC, p.name LIMIT 6');
        break;
    case 'approvals':
        $rows = $query($productRows . "p.status = 'pending' ORDER BY p.created_at");
        break;
    case 'publications':
        $rows = $query($productRows . "p.status = 'published' ORDER BY p.created_at DESC, p.id DESC");
        break;
    case 'activity':
        $rows = $query($productRows . '1 ORDER BY p.created_at DESC, p.id DESC LIMIT 30');
        break;
    case 'orders':
        $rows = $query('SELECT o.*, p.name AS product_name, p.unit, buyer.name AS buyer_name, farmer.name AS farmer_name FROM orders o JOIN products p ON p.id = o.product_id JOIN users buyer ON buyer.id = o.buyer_id JOIN users farmer ON farmer.id = o.farmer_id ORDER BY o.id DESC LIMIT 50');
        break;
    case 'accounts':
        $statement = db()->prepare("SELECT id, name, email, phone, role, location, status, verified_at FROM users WHERE role <> 'admin' AND status <> 'deleted' AND CONCAT_WS(' ', name, phone, email, location) LIKE :search ORDER BY id DESC LIMIT 50");
        $statement->execute(['search' => '%' . addcslashes($search, '%_\\') . '%']);
        $rows = $statement->fetchAll();
        break;
    case 'categories':
        $rows = $query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category = c.name AND p.status <> 'deleted') AS products FROM categories c ORDER BY c.name = 'Autres', c.id");
        break;
    case 'reports':
        $rows = $query("SELECT r.*, p.name AS product_name, p.status AS product_status, reporter.name AS reporter_name FROM product_reports r JOIN products p ON p.id = r.product_id JOIN users reporter ON reporter.id = r.reporter_id WHERE r.status = 'open' ORDER BY r.created_at");
        break;
}

$titles = [
    'overview' => ['Le Kivu, <em>en un coup d’œil.</em>', 'Gérez la communauté, les annonces et les commandes.'],
    'approvals' => ['Annonces à revoir', 'Les annonces refusées puis corrigées attendent votre décision ici.'],
    'publications' => ['Annonces en ligne', 'Retirez une annonce interdite ou trompeuse. Ses commandes restent dans l’historique.'],
    'orders' => ['Commandes', 'Les 50 plus récentes.'],
    'accounts' => ['Comptes', 'Un compte désactivé ne peut plus se connecter et ses annonces sont masquées.'],
    'categories' => ['Catégories', 'Un nouveau nom s’applique aussi aux annonces existantes.'],
    'reports' => ['Signalements', 'Annonces signalées par les membres.'],
    'activity' => ['Activité', 'Les 30 dernières annonces, tous états confondus.'],
    'backup' => ['Sauvegarde', 'Un fichier SQL complet, enregistré hors du dossier web.'],
];
$pageTitle = strip_tags($titles[$workspaceView][0]) . ' — Administration Agrilien';
$workspaceLayout = true;
require __DIR__ . '/../templates/header.php';
?>
<div class="page-head">
  <div><p class="eyebrow">Espace administrateur</p><h1><?= $titles[$workspaceView][0] ?></h1><?php if ($titles[$workspaceView][1]): ?><p><?= $titles[$workspaceView][1] ?></p><?php endif; ?></div>
  <?php if ($workspaceView === 'accounts'): ?>
    <form class="inline-search" method="get" role="search"><input type="hidden" name="view" value="accounts"><label><span class="sr-only">Chercher un compte</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Nom, téléphone, ville"></label><button class="button" type="submit">Chercher</button></form>
  <?php endif; ?>
</div>

<?php if ($workspaceView === 'overview'): ?>
  <dl class="stats"><?php foreach ($stats as $label => $number): ?><div><dt><?= $label ?></dt><dd><?= (int) $number ?></dd></div><?php endforeach; ?></dl>
  <h2>À traiter</h2>
  <ul class="todo panel">
    <li><?= icon('flag') ?><span><?= $reportCount ? $reportCount . ' signalement' . ($reportCount > 1 ? 's' : '') . ' à examiner' : 'Aucun signalement en attente' ?></span><?php if ($reportCount): ?><a class="button" href="admin.php?view=reports">Examiner</a><?php endif; ?></li>
    <li><?= icon('hourglass-medium') ?><span><?= $pendingCount ? $pendingCount . ' annonce' . ($pendingCount > 1 ? 's' : '') . ' à revoir' : 'Aucune annonce à revoir' ?></span><?php if ($pendingCount): ?><a class="button" href="admin.php?view=approvals">Revoir</a><?php endif; ?></li>
  </ul>
  <h2>Produits les plus demandés</h2>
  <?php if ($topProducts): ?>
    <ol class="ranking panel">
      <?php foreach ($topProducts as $top): ?>
        <li><?= icon('cat-' . category_art($top['category'])) ?><span><strong><?= e($top['name']) ?></strong><span class="muted"><?= e($top['farmer_name']) ?></span></span><meter min="0" max="<?= (int) $topProducts[0]['requests'] ?>" value="<?= (int) $top['requests'] ?>"></meter><b><?= (int) $top['requests'] ?> commande<?= $top['requests'] > 1 ? 's' : '' ?></b></li>
      <?php endforeach; ?>
    </ol>
  <?php else: ?><p class="quiet-note">Le classement apparaîtra avec les premières commandes.</p><?php endif; ?>

<?php elseif ($workspaceView === 'categories'): ?>
  <div class="panel categories-admin">
    <?php foreach ([...$rows, ['id' => '', 'name' => '', 'art' => 'autres', 'products' => null]] as $category): ?>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="save_category"><input type="hidden" name="category_id" value="<?= e((string) $category['id']) ?>">
        <?= icon($category['id'] ? 'cat-' . $category['art'] : 'plus-circle') ?>
        <label><span class="sr-only">Nom</span><input name="name" value="<?= e($category['name']) ?>" maxlength="60" placeholder="Nouvelle catégorie" required></label>
        <label><span class="sr-only">Dessin</span><select name="art"><?php foreach (CATEGORY_ART as $art => $label): ?><option value="<?= $art ?>" <?= $category['art'] === $art ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        <span class="muted"><?= $category['products'] === null ? '' : (int) $category['products'] . ' annonce' . ($category['products'] > 1 ? 's' : '') ?></span>
        <button class="button <?= $category['id'] ? 'button-quiet' : '' ?>" type="submit"><?= $category['id'] ? 'Enregistrer' : 'Ajouter' ?></button>
      </form>
    <?php endforeach; ?>
  </div>

<?php elseif ($workspaceView === 'backup'): ?>
  <div class="panel narrow">
    <p>Chaque sauvegarde remplace la précédente. Copiez le fichier ailleurs pour garder plusieurs versions.</p>
    <p><code><?= e(database_backup_path()) ?></code></p>
    <?= post_button('Créer la sauvegarde', ['action' => 'backup'], 'button', 'La sauvegarde existante sera remplacée. Continuer ?') ?>
  </div>

<?php elseif (!$rows): ?>
  <p class="quiet-note"><?= $search !== '' ? 'Aucun compte ne correspond à cette recherche.' : 'Rien à afficher pour l’instant.' ?></p>

<?php elseif ($workspaceView === 'reports'): ?>
  <div class="listings">
    <?php foreach ($rows as $report): ?>
      <article class="listing">
        <div class="listing-text">
          <h3><?= e($report['product_name']) ?> <?= badge('rejected', REPORT_REASONS[$report['reason']] ?? $report['reason']) ?></h3>
          <p><?= e($report['details'] ?: 'Aucun détail fourni.') ?></p>
          <p class="muted"><?= e($report['reporter_name']) ?>, le <?= e(date('d/m/Y à H:i', strtotime($report['created_at']))) ?></p>
        </div>
        <div class="actions">
          <?php if ($report['product_status'] === 'published'): ?><a class="button button-quiet" href="produit.php?id=<?= (int) $report['product_id'] ?>">Voir</a><?= post_button('Retirer l’annonce', ['product_id' => $report['product_id'], 'action' => 'delete'], 'button button-danger', 'Retirer cette annonce du marché ?') ?><?php endif; ?>
          <?= post_button('Marquer traité', ['report_id' => $report['id'], 'action' => 'resolve_report'], 'button') ?>
          <?= post_button('Sans suite', ['report_id' => $report['id'], 'action' => 'dismiss_report']) ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

<?php elseif ($workspaceView === 'orders'): ?>
  <div class="table"><table>
    <thead><tr><th>Produit</th><th>Acheteur</th><th>Agriculteur</th><th class="number">Montant</th><th>État</th></tr></thead>
    <tbody><?php foreach ($rows as $order): ?><tr>
      <td><strong><?= e($order['product_name']) ?></strong><span class="muted"><?= e(format_quantity($order['quantity'])) ?> <?= e(unit_label($order['unit'], (float) $order['quantity'])) ?>, le <?= e(date('d/m/Y', strtotime($order['created_at']))) ?></span></td>
      <td data-label="Acheteur"><?= e($order['buyer_name']) ?></td><td data-label="Agriculteur"><?= e($order['farmer_name']) ?></td>
      <td class="number" data-label="Montant"><?= e(format_price($order['total_amount'], $order['currency'])) ?></td><td data-label="État"><?= badge($order['status'], order_status_label($order['status'])) ?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>

<?php elseif ($workspaceView === 'accounts'): ?>
  <div class="table"><table>
    <thead><tr><th>Nom</th><th>Profil</th><th>Contact</th><th>Lieu</th><th>État</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody><?php foreach ($rows as $account): $isActive = $account['status'] === 'active'; $id = $account['id']; ?><tr>
      <td><strong><?= e($account['name']) ?></strong><?php if ($account['verified_at']): ?><span class="verified"><?= icon('seal-check') ?>Vérifié</span><?php endif; ?></td>
      <td data-label="Profil"><?= $account['role'] === 'farmer' ? 'Agriculteur' : 'Acheteur' ?></td>
      <td data-label="Contact"><?= e($account['phone']) ?><span class="muted"><?= e($account['email'] ?? '') ?></span></td><td data-label="Lieu"><?= e($account['location']) ?></td>
      <td data-label="État"><?= badge($isActive ? 'published' : 'rejected', $isActive ? 'Actif' : 'Désactivé') ?></td>
      <td><div class="actions">
        <?php if ($isActive && $account['role'] === 'farmer'): ?><?= $account['verified_at'] ? post_button('Retirer le badge', ['user_id' => $id, 'action' => 'unverify']) : post_button('Vérifier', ['user_id' => $id, 'action' => 'verify'], 'button') ?><?php endif; ?>
        <?= post_button($isActive ? 'Désactiver' : 'Réactiver', ['user_id' => $id, 'action' => $isActive ? 'suspend' : 'restore']) ?>
        <?= post_button('Supprimer', ['user_id' => $id, 'action' => 'delete_account'], 'button button-danger', 'Supprimer définitivement le compte de ' . $account['name'] . ' ? Ses données personnelles, messages et annonces seront effacés.') ?>
      </div></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>

<?php else: // approvals, publications, activity ?>
  <div class="listings">
    <?php foreach ($rows as $product): ?>
      <article class="listing">
        <div class="product-picture thumb art-<?= category_art($product['category']) ?>"><?= product_picture($product) ?></div>
        <div class="listing-text">
          <h3><?php if ($product['status'] === 'published'): ?><a href="produit.php?id=<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a><?php else: ?><?= e($product['name']) ?><?php endif; ?> <?= $workspaceView === 'publications' ? '' : badge($product['status'], product_status_label($product['status'])) ?></h3>
          <p><strong><?= e(format_price($product['price'], $product['currency'])) ?></strong> / <?= e($product['unit']) ?>, <?= e(format_quantity($product['quantity'])) ?> en stock</p>
          <p class="muted"><?= e($product['farmer_name']) ?>, <?= e(product_place($product)) ?></p>
          <?php if ($workspaceView === 'approvals'): ?><p><?= e($product['description']) ?></p><?php endif; ?>
        </div>
        <?php if ($workspaceView === 'approvals'): ?>
          <div class="actions"><?= post_button('Remettre en ligne', ['product_id' => $product['id'], 'action' => 'publish'], 'button') ?><?= post_button('Refuser', ['product_id' => $product['id'], 'action' => 'reject']) ?></div>
        <?php elseif ($workspaceView === 'publications'): ?>
          <div class="actions"><?= post_button('Retirer', ['product_id' => $product['id'], 'action' => 'delete'], 'button button-danger', 'Retirer cette annonce du marché ?') ?></div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../templates/footer.php'; ?>
