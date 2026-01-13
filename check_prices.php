<?php
require_once __DIR__ . '/config/database.php';
$stmt = $pdo->query("SELECT id, name, price_sale, category_id FROM products ORDER BY price_sale ASC LIMIT 20");
$cheap = $stmt->fetchAll(PDO::FETCH_ASSOC);
$output = "Cheap Items:\n";
foreach($cheap as $p) $output .= "{$p['name']} (RM {$p['price_sale']})\n";

$output .= "\nExpensive Items:\n";
foreach($expensive as $p) $output .= "{$p['name']} (RM {$p['price_sale']})\n";

file_put_contents(__DIR__ . '/prices.txt', $output);
echo $output;
?>
