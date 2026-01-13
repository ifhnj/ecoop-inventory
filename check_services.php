<?php
require 'config/database.php';
header('Content-Type: text/plain');

echo "--- Categories ---\n";
$cats = $pdo->query("SELECT * FROM categories")->fetchAll();
foreach ($cats as $c) echo "[{$c['id']}] {$c['name']}\n";

echo "\n--- Existing Photostat Items ---\n";
$items = $pdo->query("SELECT * FROM products WHERE name LIKE '%stat%' OR name LIKE '%A4%'")->fetchAll();
foreach ($items as $i) {
    echo "ID: {$i['id']} | SKU: {$i['sku']} | Name: {$i['name']} | Cat: {$i['category_id']} | Price: {$i['price_sale']}\n";
}

echo "\n--- New Supplier ---\n";
$s = $pdo->query("SELECT * FROM suppliers WHERE name LIKE '%Juara%'")->fetch();
if ($s) echo "Juara ID: " . $s['id'];
?>
