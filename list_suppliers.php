<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    require_once 'includes/db.php';
    $stmt = $pdo->query("SELECT id, name, email FROM suppliers");
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $output = "--- SUPPLIER LIST ---\n";
    foreach ($suppliers as $s) {
        $output .= "ID: " . $s['id'] . " | Name: " . $s['name'] . " | Email: " . $s['email'] . "\n";
    }
    $output .= "--- END LIST ---\n";
    
    file_put_contents('suppliers_debug.txt', $output);
    echo "Written to suppliers_debug.txt";
    
} catch (Exception $e) {
    file_put_contents('suppliers_debug.txt', "Error: " . $e->getMessage());
}
