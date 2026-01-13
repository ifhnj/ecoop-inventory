<?php
require_once __DIR__ . '/config/database.php';

$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM daily_sales_log WHERE date = ?");
$stmt->execute([$today]);
$log = $stmt->fetch(PDO::FETCH_ASSOC);

$output = "Today: $today\n";
if ($log) {
    $output .= "Log FOUND for today. (ID: {$log['id']}, Total: {$log['total_sales']})\n";
    $output .= "Button 'Tutup Kedai Sekarang' will be HIDDEN.\n";
} else {
    $output .= "Log NOT found for today.\n";
    $output .= "Button 'Tutup Kedai Sekarang' should be VISIBLE.\n";
}

file_put_contents(__DIR__ . '/check_log.txt', $output);
echo $output;
?>
