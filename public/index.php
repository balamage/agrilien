<?php
require_once __DIR__ . '/../src/bootstrap.php';

const PRODUCTS_PER_PAGE = 12;

$input = static fn (string $name): string => is_string($_GET[$name] ?? null) ? trim($_GET[$name]) : '';
$search = $input('q');
$category = isset(product_categories()[$input('categorie')]) ? $input('categorie') : '';
$town = in_array($input('lieu'), TOWNS, true) ? $input('lieu') : '';
$currency = isset(CURRENCIES[$input('devise')]) ? $input('devise') : 'CDF';
$minPrice = is_numeric($input('prix_min')) ? $input('prix_min') : '';
$maxPrice = is_numeric($input('prix_max')) ? $input('prix_max') : '';
$hasPriceRange = $minPrice !== '' || $maxPrice !== '';
// francs and dollars are listed one after the other, because the app knows no exchange rate
$sorts = ['' => ['Plus récentes', 'p.created_at DESC'], 'prix' => ['Prix croissant', 'p.currency, p.price'], 'prix_desc' => ['Prix décroissant', 'p.currency, p.price DESC']];
$sort = isset($sorts[$input('tri')]) ? $input('tri') : '';
$page = max(1, (int) $input('page'));

$onSale = "FROM products p JOIN users u ON u.id = p.user_id WHERE p.status = 'published' AND u.status = 'active' AND p.quantity > 0";
$columns = 'SELECT p.*, u.name AS farmer_name, u.phone AS farmer_phone, u.verified_at ';
$where = $onSale;
$params = [];
// each word must match, without its plural: « haricots » finds « Haricot rouge »
foreach (preg_split('/\s+/u', mb_substr($search, 0, 100, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) as $i => $word) {
    $where .= " AND CONCAT_WS(' ', p.name, p.category) LIKE :word{$i}";
    $params["word{$i}"] = '%' . addcslashes(mb_strlen($word, 'UTF-8') > 3 ? rtrim($word, 'sSxX') : $word, '%_\\') . '%';
}
if ($category !== '') {
    $where .= ' AND p.category = :category';
    $params['category'] = $category;
}
if ($town !== '') {
    $where .= ' AND p.location = :town';
    $params['town'] = $town;
}
if ($hasPriceRange) {
    $where .= ' AND p.currency = :currency AND p.price BETWEEN :min_price AND :max_price';
    $params += ['currency' => $currency, 'min_price' => $minPrice === '' ? 0 : $minPrice, 'max_price' => $maxPrice === '' ? 9999999999 : $maxPrice];
}
$statement = db()->prepare('SELECT COUNT(*) ' . $where);
$statement->execute($params);
$total = (int) $statement->fetchColumn();
$pages = max(1, (int) ceil($total / PRODUCTS_PER_PAGE));
$page = min($page, $pages);
$statement = db()->prepare($columns . $where . ' ORDER BY ' . $sorts[$sort][1] . ', p.id DESC LIMIT ' . PRODUCTS_PER_PAGE . ' OFFSET ' . ($page - 1) * PRODUCTS_PER_PAGE);
$statement->execute($params);
$products = $statement->fetchAll();
$onSaleCount = (int) db()->query('SELECT COUNT(*) ' . $onSale)->fetchColumn();
$plural = static fn (int $number): string => $number === 1 ? '' : 's';

$filters = array_filter(['q' => $search, 'categorie' => $category, 'lieu' => $town, 'tri' => $sort, 'prix_min' => $minPrice, 'prix_max' => $maxPrice, 'devise' => $hasPriceRange ? $currency : ''], static fn (string $value): bool => $value !== '');
$pageUrl = static fn (int $number): string => 'index.php?' . http_build_query($filters + ['page' => $number]) . '#marche';

$pageTitle = 'Agrilien, le marché agricole du Nord-Kivu';
$pageDescription = 'Achetez les récoltes du Nord-Kivu directement aux agriculteurs : prix, stock et lieu sur chaque annonce.';
require __DIR__ . '/../templates/header.php';
?>
<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="hero-kicker">Le marché agricole du Nord-Kivu</p>
      <h1>De la terre<br>à votre <em>table.</em></h1>
      <p class="hero-text">La belle récolte de nos agriculteurs, directement entre les mains de ceux qui la recherchent. Local, simple et juste.</p>
      <a class="button button-lime" href="#marche">Découvrir les produits<?= icon('arrow-left') ?></a>
      <p class="hero-proof"><?= icon('check-circle') ?><span><strong>Une plateforme de proximité</strong>Échanges directs avec les producteurs du Nord-Kivu</span></p>
    </div>
    <div class="hero-visual">
      <div class="hero-image">
        <img src="assets/images/champ.webp" srcset="assets/images/champ-720.webp 720w, assets/images/champ.webp 1200w" sizes="(max-width: 1000px) 92vw, 560px" width="1200" height="675" alt="Champ cultivé au coucher du soleil" fetchpriority="high">
        <p class="hero-caption"><?= icon('asterisk') ?><span><strong>Du champ au marché</strong>Une agriculture qui rapproche</span></p>
      </div>
      <a class="harvest-card" href="#marche"><?= icon('cat-cereales') ?><span><strong><?= $onSaleCount ?> produit<?= $plural($onSaleCount) ?></strong>disponible<?= $plural($onSaleCount) ?> au marché</span></a>
      <p class="hero-stamp">Cultivé<br>au Kivu<?= icon('asterisk') ?></p>
    </div>
  </div>
  <p class="wrap hero-bottom"><span>Une terre, mille richesses</span><span>Défiler pour explorer</span></p>
</section>

<section class="benefits" aria-label="Les engagements d’Agrilien">
  <ul class="wrap">
    <li><?= icon('map-pin') ?><span><strong>Un marché local</strong>Des produits issus du Nord-Kivu</span></li>
    <li><?= icon('handshake') ?><span><strong>Un contact direct</strong>Échangez avec l’agriculteur</span></li>
    <li><?= icon('eye') ?><span><strong>Une offre transparente</strong>Prix et disponibilités affichés</span></li>
  </ul>
</section>

<section class="market" id="marche">
  <div class="wrap">
    <div class="section-heading">
      <div><p class="eyebrow">Le marché local</p><h2>Les trésors de<br>nos <em>terres.</em></h2></div>
      <p>Des produits frais, cultivés avec soin par les agriculteurs de notre région. Trouvez votre prochain approvisionnement.</p>
    </div>
    <form class="market-filters" action="index.php#marche" method="get" data-market-search>
      <fieldset class="categories">
        <legend class="sr-only">Catégorie</legend>
        <?php foreach (['' => ''] + product_categories() as $item => $art): ?>
          <label class="category"><input type="radio" name="categorie" value="<?= e($item) ?>" <?= $category === $item ? 'checked' : '' ?>><span><?= icon($item === '' ? 'storefront' : 'cat-' . $art) ?><?= $item === '' ? 'Tout voir' : e($item) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="search-bar">
        <?= icon('magnifying-glass') ?>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Haricots, maïs…" aria-label="Rechercher un produit" autocomplete="off">
        <button class="button" type="submit">Rechercher</button>
      </div>
      <div class="refine">
        <label><span>Ville ou territoire</span><select name="lieu"><option value="">Partout</option><?php foreach (TOWNS as $item): ?><option <?= $town === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
        <label><span>Trier par</span><select name="tri"><?php foreach ($sorts as $value => [$label]): ?><option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
        <label><span>Prix minimum</span><input type="number" name="prix_min" min="0" step="any" value="<?= e($minPrice) ?>" inputmode="decimal"></label>
        <label><span>Prix maximum</span><input type="number" name="prix_max" min="0" step="any" value="<?= e($maxPrice) ?>" inputmode="decimal"></label>
        <label><span>Monnaie</span><select name="devise"><?php foreach (CURRENCIES as $value => $label): ?><option value="<?= $value ?>" <?= $currency === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      </div>
    </form>
    <p class="market-status" data-market-status role="status" hidden></p>
    <div data-market-results aria-busy="false">
      <?php if ($products): ?>
        <p class="market-total"><strong><?= $total ?></strong> produit<?= $plural($total) ?> disponible<?= $plural($total) ?></p>
        <div class="products"><?php foreach ($products as $product) { require __DIR__ . '/../templates/product-card.php'; } ?></div>
        <?php if ($pages > 1): ?>
          <nav class="pages" aria-label="Pages du marché">
            <?php if ($page > 1): ?><a class="button" href="<?= e($pageUrl($page - 1)) ?>">Page précédente</a><?php endif; ?>
            <span>Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a class="button" href="<?= e($pageUrl($page + 1)) ?>">Page suivante</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty">
          <img src="assets/images/recoltes/autres.svg" width="240" height="168" alt="">
          <div><h3>Aucun résultat trouvé</h3><p>Essayez un nom plus court, une autre ville ou toutes les catégories.</p><a class="button" href="index.php#marche">Voir tous les produits</a></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="join">
  <div class="wrap join-card">
    <?= icon('asterisk') ?>
    <div><p class="eyebrow">Votre récolte mérite le bon marché</p><h2>Vous cultivez.<br>On vous <em>rapproche.</em></h2><p>Présentez vos produits à des acheteurs de toute la région, sans intermédiaire compliqué.</p></div>
    <a class="button" href="inscription.php?role=farmer">Rejoindre la communauté<?= icon('arrow-left') ?></a>
  </div>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
