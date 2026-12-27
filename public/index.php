<?php
require_once __DIR__ . '/../src/bootstrap.php';

const PRODUCTS_PER_PAGE = 11; // the first card is two columns wide, so 11 fills the grid

$input = static fn (string $name): string => is_string($_GET[$name] ?? null) ? trim($_GET[$name]) : '';
$search = $input('q');
$category = in_array($input('categorie'), PRODUCT_CATEGORIES, true) ? $input('categorie') : '';
$town = in_array($input('lieu'), TOWNS, true) ? $input('lieu') : '';
$page = max(1, (int) $input('page'));

$onSale = "FROM products p JOIN users u ON u.id = p.user_id WHERE p.status = 'published' AND u.status = 'active' AND p.quantity > 0";
$columns = 'SELECT p.*, u.name AS farmer_name, u.phone AS farmer_phone, u.verified_at ';
$where = $onSale;
$params = [];
if ($search !== '') {
    $where .= ' AND p.name LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($category !== '') {
    $where .= ' AND p.category = :category';
    $params['category'] = $category;
}
if ($town !== '') {
    $where .= ' AND p.location LIKE :town';
    $params['town'] = '%' . $town . '%';
}
$statement = db()->prepare('SELECT COUNT(*) ' . $where);
$statement->execute($params);
$total = (int) $statement->fetchColumn();
$pages = max(1, (int) ceil($total / PRODUCTS_PER_PAGE));
$page = min($page, $pages);
$statement = db()->prepare($columns . $where . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ' . PRODUCTS_PER_PAGE . ' OFFSET ' . ($page - 1) * PRODUCTS_PER_PAGE);
$statement->execute($params);
$products = $statement->fetchAll();
$loaded = db()->query($columns . $onSale . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 3')->fetchAll();

$filters = array_filter(['q' => $search, 'categorie' => $category, 'lieu' => $town]);
$pageUrl = static fn (int $number): string => 'index.php?' . http_build_query($filters + ['page' => $number]) . '#marche';

$pageTitle = 'Agrilien, le marché agricole du Nord-Kivu';
$pageDescription = 'Achetez les récoltes du Nord-Kivu directement aux agriculteurs : prix, stock et contact WhatsApp sur chaque annonce.';
require __DIR__ . '/../templates/site-header.php';
?>
<section class="hero">
  <img class="hero-scene" src="assets/images/virunga.svg" width="1600" height="900" alt="" fetchpriority="high">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1>Achetez la récolte à ceux qui la cultivent</h1>
      <p>Les agriculteurs du Nord-Kivu affichent leur prix et leur stock. Vous commandez ici, ou vous leur écrivez sur WhatsApp.</p>
      <form class="hero-search" action="index.php#marche" method="get" role="search" aria-label="Chercher une récolte">
        <label><span>Produit</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Haricots…"></label>
        <label><span>Ville ou territoire</span><select name="lieu"><option value="">Partout</option><?php foreach (TOWNS as $item): ?><option <?= $town === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
        <button class="button" type="submit"><?= icon('search') ?>Chercher</button>
      </form>
    </div>
    <div class="chukudu">
      <img src="assets/images/chukudu.svg" width="900" height="640" alt="Un chukudu, la grande trottinette en bois de Goma, chargé de sacs et de bananes plantains">
      <?php foreach ($loaded as $item): ?>
        <a class="sign" href="produit.php?id=<?= (int) $item['id'] ?>"><span><?= e($item['name']) ?></span><strong><?= e(format_price($item['price'])) ?></strong><span>par <?= e($item['unit']) ?></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="market" id="marche">
  <div class="wrap">
    <h2>Au marché aujourd’hui</h2>
    <form class="market-filters" action="index.php#marche" method="get" data-market-search>
      <fieldset class="categories">
        <legend class="sr-only">Catégorie</legend>
        <label class="category"><input type="radio" name="categorie" value="" <?= $category === '' ? 'checked' : '' ?>><span>Toutes les récoltes</span></label>
        <?php foreach (PRODUCT_CATEGORIES as $item): ?>
          <label class="category"><input type="radio" name="categorie" value="<?= e($item) ?>" <?= $category === $item ? 'checked' : '' ?>><span><img src="assets/images/recoltes/<?= category_art($item) ?>.svg" width="56" height="39" alt=""><?= e($item) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="market-search">
        <label><span>Produit</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Haricots…" autocomplete="off"></label>
        <label><span>Ville ou territoire</span><select name="lieu"><option value="">Partout</option><?php foreach (TOWNS as $item): ?><option <?= $town === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
        <button class="button button-dark" type="submit">Filtrer</button>
      </div>
    </form>
    <p class="market-status" data-market-status role="status" hidden></p>
    <div data-market-results aria-busy="false">
      <?php if ($products): ?>
        <p class="market-total"><?= $total ?> annonce<?= $total === 1 ? '' : 's' ?> en ligne</p>
        <div class="products"><?php foreach ($products as $product) { require __DIR__ . '/../templates/product-card.php'; } ?></div>
        <?php if ($pages > 1): ?>
          <nav class="pages" aria-label="Pages du marché">
            <?php if ($page > 1): ?><a class="button button-dark" href="<?= e($pageUrl($page - 1)) ?>">Page précédente</a><?php endif; ?>
            <span>Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a class="button button-dark" href="<?= e($pageUrl($page + 1)) ?>">Page suivante</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty">
          <img src="assets/images/recoltes/autres.svg" width="240" height="168" alt="">
          <div><h3>Rien au marché pour cette recherche</h3><p>Essayez un nom plus court, une autre ville ou toutes les catégories.</p><a class="button button-dark" href="index.php#marche">Voir toutes les annonces</a></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="steps" id="commande">
  <div class="wrap">
    <h2>Une commande, trois étapes</h2>
    <ol class="milestones">
      <li><span class="milestone" aria-hidden="true">1</span><h3>Vous commandez</h3><p>Indiquez la quantité sur l’annonce. Le total se calcule au prix fixé par l’agriculteur.</p></li>
      <li><span class="milestone" aria-hidden="true">2</span><h3>L’agriculteur répond</h3><p>Il accepte ou il refuse. S’il accepte, la quantité est retirée de son stock et vous recevez une notification.</p></li>
      <li><span class="milestone" aria-hidden="true">3</span><h3>Vous vous arrangez</h3><p>Le paiement et la livraison se décident entre vous, sur WhatsApp. À la réception, vous confirmez et vous donnez une note.</p></li>
    </ol>
    <p class="plain">Agrilien n’encaisse rien et ne livre pas. Notre équipe relit chaque annonce avant sa mise en ligne.</p>
  </div>
</section>

<section class="sell" id="vendre">
  <div class="wrap sell-grid">
    <div class="sell-copy">
      <h2>Vous cultivez ? Peignez votre pancarte</h2>
      <p>Écrivez votre produit et votre prix : c’est ce que les acheteurs verront en premier.</p>
      <form class="sign-form" data-sign-form action="inscription.php" method="get">
        <input type="hidden" name="role" value="farmer">
        <label class="wide"><span>Produit</span><input id="produit" maxlength="40" value="Haricots rouges" autocomplete="off"></label>
        <label><span>Prix en FC</span><input id="prix" type="number" min="1" max="99999999" step="1" value="2800" inputmode="numeric"></label>
        <label><span>Unité</span><select id="unite"><?php foreach (PRODUCT_UNITS as $unit): ?><option><?= e($unit) ?></option><?php endforeach; ?></select></label>
        <button class="button wide" type="submit">Créer mon compte agriculteur</button>
      </form>
      <p class="note">Il vous faut un numéro congolais (+243). Vous publierez l’annonce complète une fois inscrit.</p>
    </div>
    <div class="big-sign">
      <span class="big-sign-name" data-sign-name>Haricots rouges</span>
      <strong data-sign-price>2 800 FC</strong>
      <span class="big-sign-unit">par <span data-sign-unit>kg</span></span>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../templates/site-footer.php'; ?>
