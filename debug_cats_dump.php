<?php
require 'config/database.php';
$cats = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('cats_dump.txt', print_r($cats, true));

// specific check for Minuman
$stmt = $pdo->query("SELECT p.name, c.name as cat_name FROM products p JOIN categories c ON p.category_id = c.id WHERE c.name LIKE '%Minuman%' OR c.name LIKE '%Makanan%'");
file_put_contents('drinks_products.txt', print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true));
?>
