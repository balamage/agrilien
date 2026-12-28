<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();
if ($user['role'] === 'admin') {
    redirect('admin.php');
}

$partner = null;
$partnerId = filter_var($_GET['avec'] ?? null, FILTER_VALIDATE_INT);
if ($partnerId) {
    $partner = message_partner($user, $partnerId) ?? abort(404, 'Cette conversation n’est pas disponible.');
}
$product = null;
if ($partner && ($productId = filter_var($_GET['produit'] ?? null, FILTER_VALIDATE_INT))) {
    $statement = db()->prepare("SELECT id, name, price, currency, unit FROM products WHERE id = :id AND user_id = :farmer AND status = 'published'");
    $statement->execute(['id' => $productId, 'farmer' => $partner['id']]);
    $product = $statement->fetch() ?: null;
}

$error = '';
$body = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $partner) {
    verify_csrf();
    $body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
    if ($body === '' || mb_strlen($body, 'UTF-8') > 2000) {
        $error = 'Écrivez un message de 2 000 caractères maximum.';
    } else {
        send_message((int) $user['id'], (int) $partner['id'], $product ? (int) $product['id'] : null, $body);
        redirect('messages.php?avec=' . (int) $partner['id']);
    }
}

$thread = [];
if ($partner) {
    $me = (int) $user['id'];
    $statement = db()->prepare('UPDATE messages SET read_at = CURRENT_TIMESTAMP WHERE recipient_id = :me AND sender_id = :other AND read_at IS NULL');
    $statement->execute(['me' => $me, 'other' => $partner['id']]);
    $statement = db()->prepare("UPDATE notifications SET read_at = CURRENT_TIMESTAMP WHERE user_id = :me AND type = 'message' AND link = :link AND read_at IS NULL");
    $statement->execute(['me' => $me, 'link' => 'messages.php?avec=' . (int) $partner['id']]);
    // shortcut: only the last 200 messages are shown, add paging if conversations grow longer
    $statement = db()->prepare('SELECT m.*, p.name AS product_name FROM messages m LEFT JOIN products p ON p.id = m.product_id WHERE (m.sender_id = :a AND m.recipient_id = :b) OR (m.sender_id = :c AND m.recipient_id = :d) ORDER BY m.id DESC LIMIT 200');
    $statement->execute(['a' => $me, 'b' => $partner['id'], 'c' => $partner['id'], 'd' => $me]);
    $thread = array_reverse($statement->fetchAll());
}

$statement = db()->prepare('SELECT u.id, u.name, u.profile_image, m.body, m.sender_id, m.created_at, (SELECT COUNT(*) FROM messages x WHERE x.sender_id = u.id AND x.recipient_id = :a AND x.read_at IS NULL) AS unread
    FROM (SELECT MAX(id) AS id FROM messages WHERE sender_id = :b OR recipient_id = :c GROUP BY IF(sender_id = :d, recipient_id, sender_id)) latest
    JOIN messages m ON m.id = latest.id JOIN users u ON u.id = IF(m.sender_id = :e, m.recipient_id, m.sender_id) ORDER BY m.id DESC');
$statement->execute(array_fill_keys(['a', 'b', 'c', 'd', 'e'], $user['id']));
$conversations = $statement->fetchAll();

$pageTitle = 'Messages — Agrilien';
$workspaceLayout = true;
require __DIR__ . '/../templates/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Votre espace Agrilien</p><h1>Vos <em>messages.</em></h1></div></div>
<?php if (!$conversations && !$partner): ?>
  <div class="empty"><img src="assets/images/recoltes/autres.svg" width="240" height="168" alt=""><div><h3>Aucun message</h3><p><?= $user['role'] === 'farmer' ? 'Les acheteurs vous écrivent depuis vos annonces. Leurs questions arrivent ici.' : 'Ouvrez une annonce et écrivez à l’agriculteur pour poser une question ou négocier.' ?></p><?php if ($user['role'] === 'buyer'): ?><a class="button" href="index.php#marche">Voir le marché</a><?php endif; ?></div></div>
<?php else: ?>
<div class="chat panel<?= $partner ? ' chat-open' : '' ?>">
  <nav class="chat-list" aria-label="Conversations">
    <?php foreach ($conversations as $conversation): ?>
      <a href="messages.php?avec=<?= (int) $conversation['id'] ?>"<?= $partner && $partner['id'] === $conversation['id'] ? ' aria-current="page"' : '' ?>><?= avatar($conversation['name'], $conversation['profile_image']) ?><span><strong><?= e($conversation['name']) ?></strong><span><?= (int) $conversation['sender_id'] === (int) $user['id'] ? 'Vous : ' : '' ?><?= e($conversation['body']) ?></span></span><?= $conversation['unread'] ? '<span class="count">' . (int) $conversation['unread'] . '</span>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($partner): ?>
  <section class="chat-thread" aria-label="Conversation avec <?= e($partner['name']) ?>">
    <header>
      <a class="chat-back" href="messages.php" aria-label="Toutes les conversations"><?= icon('arrow-left') ?></a>
      <?= avatar($partner['name'], $partner['profile_image']) ?>
      <div><strong><?= e($partner['name']) ?></strong><span class="muted"><?= e($partner['location']) ?></span></div>
      <a class="button button-quiet" href="<?= e(whatsapp_link($partner['phone'])) ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><?= icon('whatsapp-logo') ?></a>
      <a class="button button-quiet" href="tel:<?= e($partner['phone']) ?>" aria-label="Appeler"><?= icon('phone') ?></a>
    </header>
    <ol class="bubbles" data-thread aria-live="polite">
      <?php $lastProduct = null; foreach ($thread as $message): ?>
        <?php if ($message['product_name'] && $message['product_id'] !== $lastProduct): $lastProduct = $message['product_id']; ?><li class="about">À propos de : <?= e($message['product_name']) ?></li><?php endif; ?>
        <li class="<?= (int) $message['sender_id'] === (int) $user['id'] ? 'mine' : 'theirs' ?>"><p><?= nl2br(e($message['body'])) ?></p><time><?= e(date('d/m à H:i', strtotime($message['created_at']))) ?></time></li>
      <?php endforeach; ?>
    </ol>
    <form method="post" class="chat-form">
      <?= csrf_field() ?>
      <?php if ($product): ?><p class="about">À propos de : <?= e($product['name']) ?>, <?= e(format_price($product['price'], $product['currency'])) ?> / <?= e($product['unit']) ?></p><?php endif; ?>
      <?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
      <label><span class="sr-only">Votre message</span><textarea name="body" rows="2" maxlength="2000" placeholder="Votre message" required><?= e($body) ?></textarea></label>
      <button class="button" type="submit" aria-label="Envoyer"><?= icon('paper-plane-tilt') ?></button>
    </form>
  </section>
  <?php else: ?><p class="chat-none">Choisissez une conversation.</p><?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../templates/footer.php'; ?>
