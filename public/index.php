<?php
require_once __DIR__ . '/../src/bootstrap.php';

const PRODUCTS_PER_PAGE = 11; // the first card is two columns wide, so 11 fills the grid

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
$loaded = db()->query($columns . $onSale . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 3')->fetchAll();

$filters = array_filter(['q' => $search, 'categorie' => $category, 'lieu' => $town, 'tri' => $sort, 'prix_min' => $minPrice, 'prix_max' => $maxPrice, 'devise' => $hasPriceRange ? $currency : ''], static fn (string $value): bool => $value !== '');
$pageUrl = static fn (int $number): string => 'index.php?' . http_build_query($filters + ['page' => $number]) . '#marche';

$pageTitle = 'Agrilien, le marché agricole du Nord-Kivu';
$pageDescription = 'Achetez les récoltes du Nord-Kivu directement aux agriculteurs : prix, stock et lieu sur chaque annonce.';
require __DIR__ . '/../templates/header.php';
?>
<section class="hero">
  <img class="hero-scene" src="assets/images/virunga.svg" width="1600" height="900" alt="" fetchpriority="high">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1>Achetez la récolte à ceux qui la cultivent</h1>
      <p>Les agriculteurs du Nord-Kivu affichent leur prix et leur stock. Vous commandez et vous discutez directement avec eux, sans intermédiaire.</p>
      <form class="hero-search" action="index.php#marche" method="get" role="search" aria-label="Chercher une récolte">
        <label><span>Produit</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Haricots…"></label>
        <label><span>Ville ou territoire</span><select name="lieu"><option value="">Partout</option><?php foreach (TOWNS as $item): ?><option <?= $town === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
        <button class="button" type="submit"><?= icon('magnifying-glass') ?>Chercher</button>
      </form>
    </div>
    <div class="chukudu">
      <img src="assets/images/chukudu.svg" width="900" height="640" alt="Un chukudu, la grande trottinette en bois de Goma, chargé de sacs et de bananes plantains">
      <?php foreach ($loaded as $item): ?>
        <a class="sign" href="produit.php?id=<?= (int) $item['id'] ?>"><span><?= e($item['name']) ?></span><strong><?= e(format_price($item['price'], $item['currency'])) ?></strong><span>par <?= e($item['unit']) ?></span></a>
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
        <?php foreach (product_categories() as $item => $art): ?>
          <label class="category"><input type="radio" name="categorie" value="<?= e($item) ?>" <?= $category === $item ? 'checked' : '' ?>><span><?= icon('cat-' . $art) ?><?= e($item) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="market-search">
        <label><span>Produit</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Haricots…" autocomplete="off"></label>
        <label><span>Ville ou territoire</span><select name="lieu"><option value="">Partout</option><?php foreach (TOWNS as $item): ?><option <?= $town === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
        <label><span>Trier par</span><select name="tri"><?php foreach ($sorts as $value => [$label]): ?><option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
        <button class="button button-dark" type="submit">Filtrer</button>
      </div>
      <details class="price-range" <?= $hasPriceRange ? 'open' : '' ?>>
        <summary>Fourchette de prix</summary>
        <div>
          <label><span>Minimum</span><input type="number" name="prix_min" min="0" step="any" value="<?= e($minPrice) ?>" inputmode="decimal"></label>
          <label><span>Maximum</span><input type="number" name="prix_max" min="0" step="any" value="<?= e($maxPrice) ?>" inputmode="decimal"></label>
          <label><span>Monnaie</span><select name="devise"><?php foreach (CURRENCIES as $value => $label): ?><option value="<?= $value ?>" <?= $currency === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        </div>
      </details>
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
      <li><span class="milestone" aria-hidden="true">2</span><h3>L’agriculteur répond</h3><p>Il accepte ou il refuse. S’il accepte, votre commande est confirmée et la quantité est retirée de son stock.</p></li>
      <li><span class="milestone" aria-hidden="true">3</span><h3>Vous vous arrangez</h3><p>Vous payez en espèces à la livraison ou par mobile money, selon votre accord. À la réception, vous confirmez et vous donnez une note.</p></li>
    </ol>
    <p class="plain">Agrilien n’encaisse rien et ne livre pas. Une annonce vous paraît fausse ? Signalez-la, notre équipe l’examine.</p>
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
      <p class="note">Il vous faut un numéro congolais (+243). Votre annonce est en ligne dès que vous la publiez.</p>
    </div>
    <div class="big-sign">
      <span class="big-sign-name" data-sign-name>Haricots rouges</span>
      <strong data-sign-price>2 800 FC</strong>
      <span class="big-sign-unit">par <span data-sign-unit>kg</span></span>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
