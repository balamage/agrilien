<?php
// Set $workspaceLayout = true before including this file for the signed-in layout.
$visitor = current_user();
$flashMessage = take_flash();
$isWorkspace = !empty($workspaceLayout) && $visitor;
$unreadNotifications = $visitor ? unread_notifications((int) $visitor['id']) : 0;
$unreadMessages = $visitor && $visitor['role'] !== 'admin' ? unread_messages((int) $visitor['id']) : 0;
$pageDescription ??= 'Agrilien relie directement les agriculteurs et les acheteurs du Nord-Kivu.';

$links = [];
if ($isWorkspace) {
    $here = basename($_SERVER['SCRIPT_NAME']) . (isset($workspaceView) ? '?view=' . $workspaceView : '');
    $account = [
        ['notifications.php', 'Notifications', 'bell', $unreadNotifications],
        ['parametres.php', 'Paramètres', 'gear'],
    ];
    // href, label, icon, unread count, other pages that belong to this entry. The first four are the tabs on phones.
    $links = array_merge(match ($visitor['role']) {
        'admin' => [
            ['admin.php?view=overview', 'Accueil', 'house'],
            ['admin.php?view=publications', 'Annonces', 'storefront'],
            ['admin.php?view=accounts', 'Comptes', 'users'],
            ['admin.php?view=reports', 'Signalements', 'flag'],
            ['admin.php?view=approvals', 'À revoir', 'hourglass-medium'],
            ['admin.php?view=orders', 'Commandes', 'receipt'],
            ['admin.php?view=categories', 'Catégories', 'tag'],
            ['admin.php?view=activity', 'Activité', 'clock-counter-clockwise'],
            ['admin.php?view=backup', 'Sauvegarde', 'database'],
        ],
        'farmer' => [
            ['tableau-de-bord.php?view=overview', 'Accueil', 'house'],
            ['tableau-de-bord.php?view=products', 'Annonces', 'storefront', 0, ['modifier-produit.php']],
            ['commandes.php', 'Demandes', 'receipt'],
            ['messages.php', 'Messages', 'chat-circle-text', $unreadMessages],
            ['publier.php', 'Ajouter un produit', 'plus-circle'],
        ],
        default => [
            ['tableau-de-bord.php?view=overview', 'Accueil', 'house'],
            ['index.php#marche', 'Marché', 'storefront'],
            ['commandes.php', 'Commandes', 'receipt', 0, ['commander.php']],
            ['messages.php', 'Messages', 'chat-circle-text', $unreadMessages],
        ],
    }, $account);
}
$count = static fn (int $number): string => $number ? ' <span class="count">' . ($number > 9 ? '9+' : $number) . '</span>' : '';
$navLink = static function (array $link) use (&$here, $count): string {
    [$href, $label, $icon] = $link;
    $isCurrent = $here === $href || in_array($here, $link[4] ?? [], true);

    return '<a href="' . e($href) . '"' . ($isCurrent ? ' aria-current="page"' : '') . '>' . icon($icon) . '<span>' . e($label) . '</span>' . $count($link[3] ?? 0) . '</a>';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#153d2a">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <title><?= e($pageTitle ?? 'Agrilien') ?></title>
  <link rel="preload" href="assets/fonts/dm-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="assets/fonts/manrope-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/site.css">
</head>
<body<?= $isWorkspace ? ' class="workspace"' : '' ?>>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?php if ($isWorkspace): ?>
<aside class="sidebar" id="menu">
  <a class="brand" href="index.php"><img src="assets/images/logo-agrilien-160.webp" width="78" height="78" alt="Agrilien, accueil"><span>Du champ au marché, ensemble.</span></a>
  <nav aria-label="Menu de l’espace"><?= implode('', array_map($navLink, $links)) ?></nav>
  <form action="deconnexion.php" method="post"><?= csrf_field() ?><button type="submit"><?= icon('sign-out') ?><span>Déconnexion</span></button></form>
</aside>
<div class="workspace-main">
  <header class="topbar">
    <a class="topbar-user" href="parametres.php"><?= avatar($visitor['name'], $visitor['profile_image'] ?? null) ?><span><strong><?= e($visitor['name']) ?></strong><?= ['admin' => 'Administrateur', 'farmer' => 'Agriculteur', 'buyer' => 'Acheteur'][$visitor['role']] ?></span></a>
    <a class="topbar-link" href="index.php#marche">Voir le marché</a>
    <a class="topbar-icon" href="notifications.php" aria-label="Notifications<?= $unreadNotifications ? ', ' . $unreadNotifications . ' non lues' : '' ?>"><?= icon('bell') ?><?= $count($unreadNotifications) ?></a>
    <p class="clock" data-clock title="Heure de Kinshasa"><span></span><strong></strong></p>
  </header>
<?php else: ?>
<header class="site-header">
  <div class="wrap site-bar">
    <a class="brand" href="index.php"><img src="assets/images/logo-agrilien-160.webp" width="60" height="60" alt="Agrilien, accueil"><span>Du champ au marché, ensemble.</span></a>
    <button class="menu-toggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="menu"><?= icon('list') ?></button>
    <nav class="main-nav" id="menu" aria-label="Navigation principale">
      <a href="index.php"<?= basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? ' aria-current="page"' : '' ?>>Accueil</a>
      <a href="index.php#marche">Le marché</a>
      <?php if ($visitor): ?>
        <?php if ($visitor['role'] !== 'admin'): ?><a href="messages.php">Messages<?= $count($unreadMessages) ?></a><?php endif; ?>
        <a href="notifications.php">Notifications<?= $count($unreadNotifications) ?></a>
        <a class="button button-small" href="<?= $visitor['role'] === 'admin' ? 'admin.php' : 'tableau-de-bord.php' ?>">Mon espace</a>
      <?php else: ?>
        <a href="connexion.php">Connexion</a>
        <a class="button button-small" href="inscription.php">Rejoindre Agrilien</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php endif; ?>
<?php if ($flashMessage): ?><div class="flash <?= e($flashMessage['type']) ?>" role="status"><div class="wrap"><?= icon($flashMessage['type'] === 'error' ? 'warning-circle' : 'check-circle') ?><?= e($flashMessage['message']) ?></div></div><?php endif; ?>
<main id="contenu"<?= $isWorkspace ? ' class="workspace-content"' : '' ?>>
