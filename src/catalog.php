<?php
declare(strict_types=1);

const PRODUCT_UNITS = ['kg', 'sac', 'sac de 50 kg', 'bassin', 'tonne', 'pièce', 'litre', 'botte', 'caisse'];
const CURRENCIES = ['CDF' => 'Francs (FC)', 'USD' => 'Dollars ($)'];
const TOWNS = ['Goma', 'Beni', 'Butembo', 'Rutshuru', 'Masisi', 'Walikale', 'Lubero', 'Nyiragongo'];

// Keys match the product_reports.reason enum
const REPORT_REASONS = [
    'inaccurate' => 'Informations ou prix inexacts',
    'unavailable' => 'Produit indisponible',
    'inappropriate' => 'Contenu inapproprié',
    'fraud' => 'Suspicion de fraude',
    'other' => 'Autre problème',
];

// Drawings and icons a category can use: recoltes/<key>.svg and #cat-<key> in icons.svg
const CATEGORY_ART = [
    'tubercules' => 'Pommes de terre',
    'cereales' => 'Maïs',
    'legumineuses' => 'Haricots',
    'legumes' => 'Chou et tomates',
    'fruits' => 'Avocat et bananes',
    'elevage' => 'Vache',
    'cafe' => 'Café',
    'autres' => 'Panier',
];

/** @return array<string, string> category name => drawing, as managed in admin.php?view=categories */
function product_categories(): array
{
    static $categories = null;

    return $categories ??= db()->query("SELECT name, art FROM categories ORDER BY name = 'Autres', id")->fetchAll(PDO::FETCH_KEY_PAIR);
}
