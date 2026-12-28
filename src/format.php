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

function format_price(string|float|int $price, string $currency = 'CDF'): string
{
    if ($currency === 'USD') {
        return number_format((float) $price, fmod((float) $price, 1.0) === 0.0 ? 0 : 2, ',', ' ') . ' $';
    }

    return number_format((float) $price, 0, ',', ' ') . ' FC';
}

function format_quantity(string|float|int $quantity): string
{
    return rtrim(rtrim(number_format((float) $quantity, 2, ',', ' '), '0'), ',');
}

function order_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'En attente',
        'accepted' => 'Confirmée',
        'rejected' => 'Refusée',
        'completed' => 'Livrée',
        'cancelled' => 'Annulée',
        default => 'Inconnue',
    };
}

function product_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'À revoir',
        'published' => 'En ligne',
        'paused' => 'Indisponible',
        'sold' => 'Vendu',
        'rejected' => 'Refusé',
        'deleted' => 'Supprimé',
        default => 'Inconnu',
    };
}

/** « 2 sacs de 50 kg », but « 1 sac de 50 kg » and « 2 kg ». */
function unit_label(string $unit, float $quantity): string
{
    return $quantity < 2 || $unit === 'kg' ? $unit : preg_replace('/^\p{L}+/u', '$0s', $unit);
}
