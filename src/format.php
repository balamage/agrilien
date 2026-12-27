<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function whatsapp_link(string $phone, string $message = ''): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '0')) {
        $digits = '243' . substr($digits, 1);
    }

    return 'https://wa.me/' . $digits . ($message === '' ? '' : '?text=' . rawurlencode($message));
}

function format_price(string|float|int $price): string
{
    return number_format((float) $price, 0, ',', ' ') . ' FC';
}

function format_quantity(string|float|int $quantity): string
{
    return rtrim(rtrim(number_format((float) $quantity, 2, ',', ' '), '0'), ',');
}

function product_icon(string $category): string
{
    return match ($category) {
        'Fruits & légumes' => '🥑',
        'Céréales & légumineuses' => '🌾',
        'Tubercules' => '🥔',
        'Élevage' => '🐐',
        'Café & cacao' => '☕',
        default => '🌱',
    };
}

function order_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'En attente',
        'accepted' => 'Acceptée',
        'rejected' => 'Refusée',
        'completed' => 'Terminée',
        'cancelled' => 'Annulée',
        default => 'Inconnue',
    };
}

function product_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'En attente',
        'published' => 'Publié',
        'paused' => 'En pause',
        'rejected' => 'Refusé',
        default => 'Inconnu',
    };
}

/** « 2 sacs de 50 kg », but « 1 sac de 50 kg » and « 2 kg ». */
function unit_label(string $unit, float $quantity): string
{
    return $quantity < 2 || $unit === 'kg' ? $unit : preg_replace('/^\p{L}+/u', '$0s', $unit);
}

/** File name and colour class of the drawing for a category. */
function category_art(string $category): string
{
    return match ($category) {
        'Fruits & légumes' => 'fruits',
        'Céréales & légumineuses' => 'cereales',
        'Tubercules' => 'tubercules',
        'Élevage' => 'elevage',
        'Café & cacao' => 'cafe',
        default => 'autres',
    };
}

/** An icon from public/assets/images/icons.svg (Phosphor). Categories are named cat- plus category_art(). */
function icon(string $name): string
{
    return '<svg class="icon" aria-hidden="true"><use href="assets/images/icons.svg#' . $name . '"/></svg>';
}
