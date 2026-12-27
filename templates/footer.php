</main>
<?php if ($isWorkspace): ?>
</div>
<nav class="tabbar" aria-label="Raccourcis">
  <?= implode('', array_map($navLink, array_slice($links, 0, 4))) ?>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu"><?= icon('list') ?><span>Menu</span></button>
</nav>
<?php else: ?>
<footer class="site-footer">
  <svg class="hills" viewBox="0 0 1600 200" preserveAspectRatio="none" aria-hidden="true"><path fill="#125a34" d="M0 90C200 20 380 60 620 92S1100 10 1330 50 1520 84 1600 60V200H0Z"/><path fill="#0d3b26" d="M0 140C260 86 520 170 840 128S1360 96 1600 142V200H0Z"/></svg>
  <div class="wrap footer-grid">
    <p class="footer-slogan">Du champ au marché, ensemble.</p>
    <nav aria-label="Pied de page">
      <a href="index.php#marche">Le marché</a>
      <a href="index.php#commande">Comment commander</a>
      <a href="index.php#vendre">Vendre ma récolte</a>
      <a href="connexion.php">Connexion</a>
      <a href="inscription.php">Créer un compte</a>
    </nav>
    <p class="footer-place">Agrilien<br>Goma, Nord-Kivu<br>République démocratique du Congo</p>
  </div>
</footer>
<?php endif; ?>
<script src="assets/js/app.js" defer></script>
</body>
</html>
