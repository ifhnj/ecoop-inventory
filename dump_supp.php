<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

try {
    $stmt = $pdo->query("SELECT name, contact_person, phone FROM suppliers ORDER BY name");
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $output = "=== LIST OF SUPPLIERS ===\r\n";
    if (empty($suppliers)) {
        $output .= "No suppliers found.\r\n";
    }
    foreach ($suppliers as $i => $s) {
        $output .= ($i + 1) . ". " . $s['name'] . " (Contact: " . $s['contact_person'] . ")\r\n";
    }
    $output .= "=========================\r\n";
    
    $file = __DIR__ . '/dump_supp.txt';
    if(file_put_contents($file, $output) !== false) {
        echo "Successfully wrote to $file";
    } else {
        echo "Failed to write to $file";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    file_put_contents('dump_error.txt', $e->getMessage());
}
?>
