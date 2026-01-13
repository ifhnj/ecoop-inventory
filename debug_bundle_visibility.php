<?php
require_once __DIR__ . '/config/database.php';

$sku = 'SET-HDH-3344';
echo "<h1>Debugging Visibility for: $sku</h1>";

// 1. Raw Dump
$stmt = $pdo->prepare("SELECT * FROM products WHERE sku = ?");
$stmt->execute([$sku]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$p) {
    echo "<h3>❌ Item NOT FOUND in Database.</h3>";
} else {
    echo "<h3>✅ Item Found (Raw Data):</h3>";
    echo "<pre>";
    print_r($p);
    echo "</pre>";

    // 2. Check against Inventory Query Logic
    echo "<h3>Inventory Filter Check:</h3>";
    
    // Status Check
    if (isset($p['status']) && $p['status'] !== 'active') {
        echo "❌ <strong>Hidden:</strong> Status is '{$p['status']}' (Needs to be 'active').<br>";
        
        // Auto-fix attempt
        $pdo->prepare("UPDATE products SET status = 'active' WHERE id = ?")->execute([$p['id']]);
        echo "🔧 <strong>Auto-Fixed:</strong> Status set to 'active'.<br>";
    } else {
        echo "✅ Status is Active.<br>";
    }

    // Name Check
    if (empty($p['name'])) {
        echo "❌ <strong>Hidden:</strong> Name is empty.<br>";
    }

    echo "<br><strong>Try searching for '{$p['name']}' in Inventory now.</strong>";
}
?>
