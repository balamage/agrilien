<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection;

    if (!$connection) {
        $host = getenv('AGRILIEN_DB_HOST') ?: '127.0.0.1';
        $database = getenv('AGRILIEN_DB_NAME') ?: 'agrilien';
        $username = getenv('AGRILIEN_DB_USER') ?: 'root';
        $password = (string) getenv('AGRILIEN_DB_PASSWORD');
        $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

        $connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Kinshasa time, like the workspace clock; the DRC has no daylight saving
        $connection->exec("SET time_zone = '+01:00'");
    }

    return $connection;
}
