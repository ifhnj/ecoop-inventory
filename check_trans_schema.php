<?php
require_once 'config/database.php';

try {
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'delivery_status'");
    $col = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "COLUMN: " . $col['Field'] . "\n";
    echo "TYPE: " . $col['Type'] . "\n";
    
    // Also check payment_method
    $stmt2 = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'payment_method'");
    $col2 = $stmt2->fetch(PDO::FETCH_ASSOC);
    echo "PAYMENT COL: " . ($col2 ? $col2['Field'] : 'MISSING') . "\n";
    
    file_put_contents('schema_check_result.txt', "STATUS:{$col['Type']}|PAYMENT:" . ($col2['Field']??'MISSING'));

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
