<?php
require_once 'config/database.php';
try {
    // Fix NULL or Empty delivery_status
    $stmt = $pdo->prepare("UPDATE transactions SET delivery_status = 'pending' WHERE delivery_status IS NULL OR delivery_status = ''");
    $stmt->execute();
    $count = $stmt->rowCount();
    
    echo "<h2>Fixed $count blank statuses.</h2>";
    echo "Please refresh your page.";

} catch (Exception $e) {
    echo $e->getMessage();
}
?>
