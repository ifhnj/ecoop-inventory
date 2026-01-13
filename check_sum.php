<?php
require_once __DIR__ . '/config/database.php';

$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM transactions WHERE DATE(created_at) = CURDATE()");
$total = $stmt->fetchColumn();

$output = "";
$output .= "Today's Total: RM " . ($total ?: 0) . "\n";

$count = $pdo->query("SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$output .= "Transaction Count: $count\n";

if ($total > 1000) {
    $output .= "FAIL: Total is too high!\n";
} elseif ($total == 0) {
    $output .= "FAIL: Total is zero!\n";
} else {
    $output .= "PASS: Total is within realistic range.\n";
}

file_put_contents(__DIR__ . '/check_result.txt', $output);
echo $output;
?>
