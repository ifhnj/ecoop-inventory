<?php
// fix_typo.php
require_once 'config/database.php';

try {
    $sql = "UPDATE products SET name = REPLACE(name, 'Fabre', 'Faber') WHERE name LIKE '%Fabre%'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    $count = $stmt->rowCount();
    echo "<h3>✅ Typo Fixed!</h3>";
    echo "Updated $count items (Fabre -> Faber).";
    echo "<br><br><a href='transactions/stock_out.php'>Back to POS</a>";

} catch (Exception $e) {
    echo "Error: " .$e->getMessage();
}
?>
