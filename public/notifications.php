<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $notificationId = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
    if ($notificationId) {
        $statement = db()->prepare('UPDATE notifications SET read_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $notificationId, 'user_id' => $user['id']]);
    } elseif (($_POST['action'] ?? '') === 'read_all') {
        $statement = db()->prepare('UPDATE notifications SET read_at = CURRENT_TIMESTAMP WHERE user_id = :user_id AND read_at IS NULL');
        $statement->execute(['user_id' => $user['id']]);
    } else {
        abort(400, 'Action de notification invalide.');
    }
    redirect('notifications.php');
}

$statement = db()->prepare('SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 100');
$statement->execute(['user_id' => $user['id']]);
$notifications = $statement->fetchAll();
$unreadCount = count(array_filter($notifications, static fn(array $notification): bool => $notification['read_at'] === null));
$pageTitle = 'Notifications — Agrilien';
$workspaceLayout = true;
require __DIR__ . '/../templates/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Votre espace Agrilien</p><h1>Vos <em>notifications.</em></h1></div><?= $unreadCount ? post_button('Tout marquer comme lu', ['action' => 'read_all']) : '' ?></div>
<?php if (!$notifications): ?>
  <p class="quiet-note">Rien de nouveau pour l’instant.</p>
<?php else: ?>
  <ul class="notifications panel">
    <?php foreach ($notifications as $notification): ?>
      <li<?= $notification['read_at'] === null ? ' class="unread"' : '' ?>>
        <?= icon(['order' => 'receipt', 'message' => 'chat-circle-text', 'review' => 'star', 'report' => 'flag'][$notification['type']] ?? 'bell') ?>
        <div><a href="<?= e($notification['link']) ?>"><strong><?= e($notification['title']) ?></strong></a><p><?= e($notification['message']) ?></p><time class="muted"><?= e(date('d/m/Y à H:i', strtotime($notification['created_at']))) ?></time></div>
        <?= $notification['read_at'] === null ? post_button('Marquer comme lu', ['notification_id' => $notification['id']]) : '' ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php require __DIR__ . '/../templates/footer.php'; ?>
