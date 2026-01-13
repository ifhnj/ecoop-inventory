<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Fixing Supplier Orders (Pustaka Rakyat)</h1>";

// 1. Identify IDs
$target_id = 1; // The one linked to user 'pustakar_sup'
$source_id = 9; // The duplicate one with orders

echo "Target Supplier ID: <strong>$target_id</strong><br>";
echo "Source (Duplicate) ID: <strong>$source_id</strong><br><br>";

// 2. Check Order Counts Before
$count_target = $pdo->query("SELECT COUNT(*) FROM transactions WHERE supplier_id = $target_id")->fetchColumn();
$count_source = $pdo->query("SELECT COUNT(*) FROM transactions WHERE supplier_id = $source_id")->fetchColumn();

echo "Orders Before Fix:<br>";
echo "- Target (ID $target_id): $count_target<br>";
echo "- Source (ID $source_id): $count_source<br>";

// 3. Migrate Orders
if ($count_source > 0) {
    echo "<hr><h3>Migrating Orders...</h3>";
    $sql = "UPDATE transactions SET supplier_id = ? WHERE supplier_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$target_id, $source_id]);
    echo "✅ Moved " . $stmt->rowCount() . " transactions from ID $source_id to ID $target_id.<br>";
} else {
    echo "<hr>No orders in Source ID to move.<br>";
}

// 4. Migrate Products (if any)
$prod_count = $pdo->query("SELECT COUNT(*) FROM products WHERE supplier_id = $source_id")->fetchColumn();
if ($prod_count > 0) {
    $pdo->prepare("UPDATE products SET supplier_id = ? WHERE supplier_id = ?")->execute([$target_id, $source_id]);
    echo "✅ Moved $prod_count products from ID $source_id to ID $target_id.<br>";
}

// 5. Mark Duplicate as Inactive (Rename)
$pdo->prepare("UPDATE suppliers SET name = CONCAT(name, ' (DUPLICATE - DO NOT USE)') WHERE id = ?")->execute([$source_id]);
echo "✅ Marked Supplier ID $source_id as DUPLICATE.<br>";


// 6. Check Final Status
echo "<hr><h3>Final Status:</h3>";
$final_target = $pdo->query("SELECT COUNT(*) FROM transactions WHERE supplier_id = $target_id")->fetchColumn();
echo "<strong>Target ID $target_id now has: $final_target orders.</strong> (Should be > 0)<br>";
?>
