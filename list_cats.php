<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';

try {
    $stmt = $pdo->query("SELECT * FROM categories");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "--- LIST OF CATEGORIES ---\n";
    if (empty($categories)) {
        echo "No categories found in database.\n";
    }
    foreach ($categories as $c) {
        echo "ID: " . $c['id'] . " - Name: [" . $c['name'] . "]\n";
    }
    echo "--- END LIST ---\n";

} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
}
?>
