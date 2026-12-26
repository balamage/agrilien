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
