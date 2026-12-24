<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Turn off HTML error reporting to avoid breaking JSON output
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');

$query = trim($_GET['q'] ?? '');
$q_len = function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') : strlen($query);

try {
    if ($q_len < 2) {
        echo json_encode(['success' => false, 'total' => 0, 'results' => [], 'products' => []]);
        exit;
    }

    $term = '%' . $query . '%';
    $prefix_term = $query . '%';

    $count_row = fetch_one(
        "SELECT COUNT(*) AS cnt
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         WHERE p.is_active = 1
           AND (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)",
        [$term, $term, $term]
    );
    $total = (int)($count_row['cnt'] ?? 0);

    $sql = "SELECT p.id, p.name, p.price, p.original_price, p.stock, p.discount_percentage,
                   p.image, p.slug, c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.is_active = 1
              AND (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)
            ORDER BY CASE WHEN p.name LIKE ? THEN 0 ELSE 1 END ASC,
                     CASE WHEN p.stock > 0 THEN 0 ELSE 1 END ASC,
                     p.name ASC
            LIMIT 10";

    $products = fetch_all($sql, [$term, $term, $term, $prefix_term]);

    echo json_encode([
        'success' => true,
        'total' => $total,
        'results' => $products,
        'products' => $products,
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Unable to search products right now.', 'results' => [], 'products' => []]);
}
