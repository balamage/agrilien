<?php
// shortcut: only the landing page uses this layout; move the other public pages here, then delete the public half of header.php and footer.php
$visitor = current_user();
$flashMessage = take_flash();
$unreadNotifications = $visitor ? unread_notifications((int) $visitor['id']) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0d3b26">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preload" href="assets/fonts/familjen-grotesk-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/site.css">
</head>
<body>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="site-header">
  <div class="wrap site-bar">
    <a class="brand" href="index.php"><img src="assets/images/logo-agrilien-160.webp" width="56" height="56" alt="Agrilien, accueil"></a>
    <button class="menu-toggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="site-nav"><?= icon('list') ?></button>
    <nav class="main-nav" id="site-nav" aria-label="Navigation principale">
      <a href="index.php#marche">Le marché</a>
      <a href="index.php#commande">Comment commander</a>
      <?php if ($visitor): ?>
        <?php if ($visitor['role'] === 'farmer'): ?><a href="publier.php">Publier un produit</a><?php endif; ?>
        <a href="notifications.php">Notifications<?php if ($unreadNotifications): ?> <span class="count"><?= $unreadNotifications > 9 ? '9+' : $unreadNotifications ?></span><?php endif; ?></a>
        <form action="deconnexion.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="nav-text" type="submit">Déconnexion</button></form>
        <a class="button button-small" href="<?= $visitor['role'] === 'admin' ? 'admin.php' : 'tableau-de-bord.php' ?>">Mon espace</a>
      <?php else: ?>
        <a href="index.php#vendre">Vendre</a>
        <a href="connexion.php">Connexion</a>
        <a class="button button-small" href="inscription.php">Créer un compte</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if ($flashMessage): ?><div class="flash <?= e($flashMessage['type']) ?>" role="status"><div class="wrap"><?= e($flashMessage['message']) ?></div></div><?php endif; ?>
<main id="contenu">
