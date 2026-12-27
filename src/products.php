<?php
declare(strict_types=1);

const PRODUCT_FIELDS = ['name', 'category', 'description', 'price', 'currency', 'unit', 'quantity', 'location', 'place'];

/** Reads the listing form. @return array{0: array<string, string>, 1: string} the values and an error message, empty when valid */
function read_product_form(float $minimumQuantity): array
{
    $values = [];
    foreach (PRODUCT_FIELDS as $field) {
        $values[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }
    $error = match (true) {
        $values['name'] === '' || mb_strlen($values['name'], 'UTF-8') > 140 => 'Donnez un nom de 140 caractères maximum.',
        !isset(product_categories()[$values['category']]) => 'Choisissez une catégorie.',
        !is_numeric($values['price']) || (float) $values['price'] < 0.01 || (float) $values['price'] > 9999999999 => 'Indiquez un prix supérieur à zéro.',
        !isset(CURRENCIES[$values['currency']]) => 'Choisissez francs ou dollars.',
        !in_array($values['unit'], PRODUCT_UNITS, true) => 'Choisissez une unité.',
        !is_numeric($values['quantity']) || (float) $values['quantity'] < $minimumQuantity || (float) $values['quantity'] > 9999999999 => 'Indiquez une quantité valable.',
        !in_array($values['location'], TOWNS, true) => 'Choisissez une ville ou un territoire.',
        mb_strlen($values['place'], 'UTF-8') > 120 => 'Le lieu exact est limité à 120 caractères.',
        $values['description'] === '' => 'Décrivez votre produit.',
        default => '',
    };

    return [$values, $error];
}

/** The orders of a member, those waiting for an answer first, ready for templates/order-card.php. */
function member_orders(array $user, bool $openOnly = false): array
{
    [$mine, $other] = $user['role'] === 'farmer' ? ['farmer_id', 'buyer_id'] : ['buyer_id', 'farmer_id'];
    $statement = db()->prepare("SELECT o.*, p.name AS product_name, p.unit, p.category, p.image_path, u.name AS other_name, u.phone AS other_phone, r.rating AS review_rating
        FROM orders o JOIN products p ON p.id = o.product_id JOIN users u ON u.id = o.{$other} LEFT JOIN reviews r ON r.order_id = o.id
        WHERE o.{$mine} = :user_id" . ($openOnly ? " AND o.status IN ('pending', 'accepted')" : '') . " ORDER BY o.status = 'pending' DESC, o.created_at DESC, o.id DESC");
    $statement->execute(['user_id' => $user['id']]);

    return $statement->fetchAll();
}
