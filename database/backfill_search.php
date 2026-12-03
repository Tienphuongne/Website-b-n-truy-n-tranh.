<?php

/**
 * Điền cột tìm kiếm không dấu cho dữ liệu đang có.
 * Chạy sau migration:
 *   php database/backfill_search.php
 */

require_once __DIR__ . '/../configs/env.php';
require_once __DIR__ . '/../configs/helper.php';

if (DB_NAME === '') {
    fwrite(STDERR, "Chưa cấu hình DB_NAME trong .env\n");
    exit(1);
}

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
$pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, DB_OPTIONS);

function column_exists(PDO $pdo, $table, $column)
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :column'
    );
    $statement->execute(['table' => $table, 'column' => $column]);

    return (int) $statement->fetchColumn() > 0;
}

$required = [
    ['products', 'name_search'],
    ['products', 'short_description_search'],
    ['products', 'description_search'],
    ['authors', 'name_search'],
    ['publishers', 'name_search'],
];
foreach ($required as [$table, $column]) {
    if (!column_exists($pdo, $table, $column)) {
        fwrite(STDERR, "Thiếu cột $table.$column. Hãy chạy migration 20261203_online_payment_cart_search.sql trước.\n");
        exit(1);
    }
}

$pdo->beginTransaction();
try {
    $products = $pdo->query('SELECT id, name, short_description, description FROM products')->fetchAll();
    $updateProduct = $pdo->prepare(
        'UPDATE products
         SET name_search = :name_search,
             short_description_search = :short_description_search,
             description_search = :description_search
         WHERE id = :id'
    );
    foreach ($products as $product) {
        $updateProduct->execute([
            'id' => (int) $product['id'],
            'name_search' => limit_text(normalize_search($product['name']), 255),
            'short_description_search' => limit_text(normalize_search($product['short_description']), 500),
            'description_search' => normalize_search($product['description']),
        ]);
    }

    $authors = $pdo->query('SELECT id, name FROM authors')->fetchAll();
    $updateAuthor = $pdo->prepare('UPDATE authors SET name_search = :name_search WHERE id = :id');
    foreach ($authors as $author) {
        $updateAuthor->execute([
            'id' => (int) $author['id'],
            'name_search' => limit_text(normalize_search($author['name']), 255),
        ]);
    }

    $publishers = $pdo->query('SELECT id, name FROM publishers')->fetchAll();
    $updatePublisher = $pdo->prepare('UPDATE publishers SET name_search = :name_search WHERE id = :id');
    foreach ($publishers as $publisher) {
        $updatePublisher->execute([
            'id' => (int) $publisher['id'],
            'name_search' => limit_text(normalize_search($publisher['name']), 255),
        ]);
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Backfill thất bại: ' . $exception->getMessage() . "\n");
    exit(1);
}

echo "Đã chuẩn hóa tìm kiếm: "
    . count($products) . " sản phẩm, "
    . count($authors) . " tác giả, "
    . count($publishers) . " nhà xuất bản.\n";
