<?php
require_once __DIR__ . '/includes/header.php';

echo "<h1>Debug Supplier View</h1>";

$user_id = $_SESSION['user_id'] ?? 0;
echo "User ID: $user_id<br>";

// 1. Get Supplier
$stmt = $pdo->prepare("SELECT id, name FROM suppliers WHERE user_id = ?");
$stmt->execute([$user_id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    echo "❌ No Supplier Linked!<br>";
} else {
    echo "✅ Linked Supplier: <strong>{$supplier['name']} (ID: {$supplier['id']})</strong><br>";
    $sid = $supplier['id'];

    // 2. Test Dashboard Query
    echo "<hr><h3>Dashboard Query Test</h3>";
    $sql_dash = "SELECT COUNT(*) FROM transactions WHERE type='in' AND delivery_status='pending' AND supplier_id = ?";
    $items = [$sid];
    
    $stmt = $pdo->prepare($sql_dash);
    $stmt->execute($items);
    $cnt = $stmt->fetchColumn();
    echo "Query: $sql_dash<br>";
    echo "Params: " . implode(',', $items) . "<br>";
    echo "Result: <strong>$cnt</strong> (Should be > 0)<br>";

    // 3. Test Orders Page Query
    echo "<hr><h3>Orders Page Query Test</h3>";
    $sql_orders = "SELECT id, reference_no, type, status, delivery_status FROM transactions WHERE supplier_id = ? AND type = 'in' ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql_orders);
    $stmt->execute([$sid]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Query: $sql_orders<br>";
    echo "Found: <strong>" . count($rows) . "</strong> rows.<br>";
    
    if (count($rows) > 0) {
        echo "<table border='1'><tr><th>ID</th><th>Ref</th><th>Type</th><th>Status</th><th>Del Status</th></tr>";
        foreach ($rows as $r) {
            echo "<tr>";
            echo "<td>{$r['id']}</td>";
            echo "<td>{$r['reference_no']}</td>";
            echo "<td>{$r['type']}</td>";
            echo "<td>{$r['status']}</td>";
             echo "<td>{$r['delivery_status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}
?>
