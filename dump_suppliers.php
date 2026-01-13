<?php
require 'config/database.php';
$s = $pdo->query("SELECT * FROM suppliers")->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('suppliers_dump.txt', print_r($s, true));

$p_count = $pdo->query("SELECT COUNT(*) FROM products WHERE supplier_id IS NOT NULL")->fetchColumn();
file_put_contents('products_linked.txt', "Linked Products: " . $p_count);
?>
