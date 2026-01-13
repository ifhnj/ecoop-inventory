<?php
require_once 'config/database.php';
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("DELETE FROM daily_sales_log WHERE date = ?");
    $stmt->execute([$today]);
    echo "SUCCESS: Laporan untuk tarikh $today telah dipadam.";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
