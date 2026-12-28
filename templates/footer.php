</main>
<?php if ($isWorkspace): ?>
</div>
<nav class="tabbar" aria-label="Raccourcis">
  <?= implode('', array_map($navLink, array_slice($links, 0, 4))) ?>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu"><?= icon('list') ?><span>Menu</span></button>
</nav>
<?php else: ?>
<footer class="site-footer">
  <div class="wrap footer-grid">
    <div>
      <a class="brand" href="index.php"><img src="assets/images/logo-agrilien-160.webp" width="60" height="60" alt="Agrilien, accueil"><span>Du champ au marché, ensemble.</span></a>
      <p>Ensemble, rapprochons les champs des marchés et faisons grandir l’agriculture du Nord-Kivu.</p>
    </div>
    <nav aria-label="Pied de page">
      <h2>Explorer</h2>
      <a href="index.php#marche">Le marché</a>
      <a href="inscription.php">Créer un compte</a>
      <a href="connexion.php">Se connecter</a>
    </nav>
    <div>
      <h2>Au cœur du Kivu</h2>
      <p><?= icon('map-pin') ?>Goma, Nord-Kivu, RDC</p>
      <p><?= icon('cat-tubercules') ?>Fait pour celles et ceux qui cultivent</p>
    </div>
  </div>
  <div class="wrap footer-bottom"><span>© <?= date('Y') ?> Agrilien. Cultivons les liens.</span><span>Une initiative au service des producteurs du Nord-Kivu</span></div>
</footer>
<?php endif; ?>
<script src="assets/js/app.js" defer></script>
</body>
</html>
