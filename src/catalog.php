<?php
declare(strict_types=1);

const PRODUCT_CATEGORIES = ['Fruits & légumes', 'Céréales & légumineuses', 'Tubercules', 'Élevage', 'Café & cacao', 'Autres'];
const PRODUCT_UNITS = ['kg', 'sac de 50 kg', 'pièce', 'litre', 'botte', 'caisse'];
const TOWNS = ['Goma', 'Beni', 'Butembo', 'Rutshuru', 'Masisi', 'Walikale', 'Lubero', 'Nyiragongo'];

// Keys match the product_reports.reason enum
const REPORT_REASONS = [
    'inaccurate' => 'Informations ou prix inexacts',
    'unavailable' => 'Produit indisponible',
    'inappropriate' => 'Contenu inapproprié',
    'fraud' => 'Suspicion de fraude',
    'other' => 'Autre problème',
];

function product_count(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM products p JOIN users u ON u.id = p.user_id WHERE p.status = 'published' AND u.status = 'active' AND p.quantity > 0")->fetchColumn();
}
