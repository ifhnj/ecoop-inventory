<?php
require_once 'config/database.php';

$tables = [
    'products', 
    'transactions', 
    'suppliers', 
    'users', 
    'teachers', 
    'photostat_debts', 
    'nametag_orders', 
    'general_debts'
];

echo "Checking Table Row Counts...\n";
foreach ($tables as $t) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        echo str_pad($t, 20) . ": $count rows\n";
    } catch (Exception $e) {
        echo str_pad($t, 20) . ": [ERROR] " . $e->getMessage() . "\n";
    }
}
?>
