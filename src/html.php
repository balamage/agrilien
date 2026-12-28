<?php
declare(strict_types=1);

/** An icon from public/assets/images/icons.svg (Phosphor). Categories are named cat- plus category_art(). */
function icon(string $name): string
{
    return '<svg class="icon" aria-hidden="true"><use href="assets/images/icons.svg#' . $name . '"/></svg>';
}

function category_art(string $category): string
{
    return product_categories()[$category] ?? 'autres';
}

/** The photo of a listing, or the drawing of its category. */
function product_picture(array $product, string $alt = ''): string
{
    $art = category_art($product['category']);

    return $product['image_path']
        ? '<img class="photo" src="' . e($product['image_path']) . '" alt="' . e($alt) . '" loading="lazy">'
        : '<img class="drawing" src="assets/images/recoltes/' . $art . '.svg" width="400" height="280" alt="" loading="lazy">';
}

function product_place(array $product): string
{
    return $product['location'] . ($product['place'] ? ', ' . $product['place'] : '');
}

function avatar(string $name, ?string $image): string
{
    return $image
        ? '<img class="avatar" src="' . e($image) . '" alt="">'
        : '<span class="avatar" aria-hidden="true">' . e(mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8')) . '</span>';
}

function badge(string $status, string $label): string
{
    return '<span class="badge badge-' . e($status) . '">' . e($label) . '</span>';
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** A form with only a button. app.js asks for confirmation when $confirm is set. */
function post_button(string $label, array $fields, string $class = 'button button-quiet', string $confirm = '', string $page = ''): string
{
    $html = '<form method="post"' . ($page === '' ? '' : ' action="' . e($page) . '"') . ($confirm === '' ? '' : ' data-confirm="' . e($confirm) . '"') . '>' . csrf_field();
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e((string) $value) . '">';
    }

    return $html . '<button class="' . e($class) . '" type="submit">' . e($label) . '</button></form>';
}

/** Shows an error page in the site layout and stops. */
function abort(int $code, string $message): never
{
    http_response_code($code);
    $pageTitle = 'Page indisponible — Agrilien';
    require __DIR__ . '/../templates/header.php';
    echo '<section class="notice wrap"><img src="assets/images/recoltes/autres.svg" width="240" height="168" alt=""><h1>' . e($message) . '</h1><p><a class="button" href="index.php#marche">Voir le marché</a></p></section>';
    require __DIR__ . '/../templates/footer.php';
    exit;
}
