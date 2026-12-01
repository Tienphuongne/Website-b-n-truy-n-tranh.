<?php

$databaseHost = getenv('DB_HOST') ?: 'db';
$databasePort = getenv('DB_PORT') ?: '3306';
$databaseName = getenv('DB_NAME') ?: 'manga_house';
$databaseUser = getenv('DB_USERNAME') ?: 'manga_app';
$databasePassword = getenv('DB_PASSWORD') ?: '';
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $databaseHost,
    $databasePort,
    $databaseName
);

$pdo = null;
for ($attempt = 0; $attempt < 30; $attempt++) {
    try {
        $pdo = new PDO($dsn, $databaseUser, $databasePassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        break;
    } catch (PDOException $exception) {
        if ($attempt === 29) {
            throw $exception;
        }
        sleep(2);
    }
}

$tables = [
    'categories',
    'genres',
    'authors',
    'publishers',
    'products',
    'product_genres',
    'product_images',
    'cart_details',
    'orders',
    'order_details',
    'cancellation_requests',
    'payments',
    'return_requests',
    'return_request_media',
    'reviews',
    'review_media',
    'wishlists',
];

foreach ($tables as $table) {
    if ((int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn() > 0) {
        echo "Existing Codespaces data found; demo seed skipped.\n";
        return;
    }
}

echo "Empty Codespaces database detected; loading demo catalog.\n";
require dirname(__DIR__) . '/database/seed.php';
