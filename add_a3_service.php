<?php
require 'config/database.php';

echo "<h1>Adding A3 Photostat Service...</h1>";

$name = "Servis Fotostat (A3)";
$sku = "SVC-PHOTO-A3";
$cat_id = 26; // Perkhidmatan
$supp_id = 11; // Juara Salin
$cost = 0.05; // Dummy cost
$price = 0.20; // 2x A4 price
$stock = 99999; // Service

// Check if exists
$stmt = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
$stmt->execute([$sku]);
if ($stmt->fetch()) {
    echo "Item already exists!";
} else {
    $stmt = $pdo->prepare("INSERT INTO products (sku, name, category_id, supplier_id, price_cost, price_sale, stock_quantity, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())");
    $stmt->execute([$sku, $name, $cat_id, $supp_id, $cost, $price, $stock]);
    echo "Successfully added: $name (RM $price)";
}
?>
