<?php
declare(strict_types=1);

set_exception_handler(static function (Throwable $exception): void {
    error_log('Agrilien: ' . $exception);
    if (!headers_sent()) {
        http_response_code(500);
    }
    exit('Une erreur est survenue. Veuillez réessayer dans quelques instants.');
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/format.php';
require_once __DIR__ . '/html.php';
require_once __DIR__ . '/messages.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/uploads.php';
