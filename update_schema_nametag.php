<?php
// update_schema_nametag.php
require_once 'config/database.php';

try {
    echo "<h2>🛠 Creating Nametag Orders Table...</h2>";
    
    // Create nametag_orders table
    $sql = "CREATE TABLE IF NOT EXISTS nametag_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_name VARCHAR(100) NOT NULL,
        student_class VARCHAR(50) NOT NULL,
        form_level INT NOT NULL CHECK (form_level BETWEEN 1 AND 5),
        status ENUM('pending', 'submitted', 'received') DEFAULT 'pending',
        batch_id INT DEFAULT NULL, -- To group orders sent together
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "✅ Table 'nametag_orders' created successfully.<br>";

    echo "<h3>🎉 Schema Update Complete!</h3>";
    echo "<a href='index.php'>Go to Dashboard</a>";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
