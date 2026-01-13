<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Inventory Debugger</h1>";

// Simulate Page 2 Params
$page = 2;
$limit = 50;
$offset = 50;
$search = '';
$cat_filter = '';
$low_stock = 0;

echo "<h3>Parameters</h3>";
echo "Page: $page <br>";
echo "Limit: $limit <br>";
echo "Offset: $offset <br>";

// 1. COUNT QUERY
$where = "WHERE (p.name LIKE ? OR p.sku LIKE ?)";
$params = ["%$search%", "%$search%"];

$count_sql = "SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id = c.id $where";

echo "<h3>Count Query</h3>";
echo "<code>$count_sql</code><br>";
echo "Params: " . json_encode($params) . "<br>";

$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute($params);
$total_rows = $stmt_count->fetchColumn();

echo "<strong>Total Rows: $total_rows</strong><br>";

// 2. DATA QUERY
$sql = "SELECT p.id, p.name FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN suppliers s ON p.supplier_id = s.id 
        $where
        ORDER BY p.name ASC
        LIMIT $limit OFFSET $offset";

echo "<h3>Data Query (Page 2)</h3>";
echo "<code>$sql</code><br>";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

echo "<strong>Fetched Count: " . count($products) . "</strong><br>";

if (count($products) > 0) {
    echo "<pre>";
    print_r($products);
    echo "</pre>";
} else {
    echo "NO DATA FOUND on Page 2.<br>";
}

// Check if LIMIT OFFSET syntax is supported by trying alternate syntax
$sql_alt = "SELECT p.id, p.name FROM products p $where ORDER BY p.name ASC LIMIT $offset, $limit";
echo "<h3>Alternate Syntax Query (LIMIT $offset, $limit)</h3>";
$stmt_alt = $pdo->prepare($sql_alt);
$stmt_alt->execute($params);
$products_alt = $stmt_alt->fetchAll();
echo "<strong>Fetched Count (Alt): " . count($products_alt) . "</strong><br>";

?>
