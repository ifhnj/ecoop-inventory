<?php
require_once __DIR__ . '/config/database.php';
// Pustaka Rakyat ID = 1
$stmt = $pdo->query("SELECT id, name, price_cost FROM products WHERE supplier_id = 1 LIMIT 10");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h1>Products for Pustaka Rakyat (ID 1)</h1>";
if (!$products) {
    echo "No products found! We need to assign some products to ID 1 first.";
} else {
    echo "<pre>" . print_r($products, true) . "</pre>";
}
?>
