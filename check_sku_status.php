<?php
require_once __DIR__ . '/config/database.php';

$sku = 'SET-HDH-3344';
echo "<h1>Checking SKU: $sku</h1>";

// 1. Check Product Table
$p = $pdo->prepare("SELECT * FROM products WHERE sku = ?");
$p->execute([$sku]);
$product = $p->fetch(PDO::FETCH_ASSOC);

if ($product) {
    echo "<h3>Product Found!</h3>";
    echo "ID: " . $product['id'] . "<br>";
    echo "Name: " . $product['name'] . "<br>";
    echo "Status: Active (Exists in DB)<br>";

    // 2. Check Transactions
    $t = $pdo->prepare("SELECT COUNT(*) FROM transaction_items WHERE product_id = ?");
    $t->execute([$product['id']]);
    $count = $t->fetchColumn();

    echo "<h3>Transaction Usage</h3>";
    echo "Used in <strong>$count</strong> transactions.<br>";
    
    if ($count > 0) {
        echo "<br><span style='color:red; font-weight:bold;'>Cannot Delete: Product has history.</span>";
    } else {
        echo "<br><span style='color:green;'>Safe to Delete (No history).</span>";
    }

} else {
    echo "<h3>Product Not Found.</h3>";
    echo "SKU is free to use.";
}
?>
