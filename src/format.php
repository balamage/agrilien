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

/** Lucide icons (ISC licence). */
function icon(string $name): string
{
    $paths = [
        'search' => '<path d="m21 21-4.3-4.3"/><circle cx="11" cy="11" r="8"/>',
        'map-pin' => '<path d="M20 10c0 5-5.5 10.2-7.4 11.8a1 1 0 0 1-1.2 0C9.5 20.2 4 15 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'message' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    ];

    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}
