<?php
// fix_email_column.php
require_once 'config/database.php';

try {
    echo "<h2>🛠️ Fixing Database Schema...</h2>";
    
    // Check if column exists
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('email', $columns)) {
        echo "✅ 'email' column ALREADY EXISTS.<br>";
    } else {
        echo "⚠️ 'email' column MISSING. Adding it now...<br>";
        // Add column
        $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(100) AFTER username");
        echo "✅ 'email' column SUCCESSFULLY ADDED.<br>";
        
        // Update existing users with dummy emails to avoid unique constraints if we add them later
        $pdo->exec("UPDATE users SET email = CONCAT(username, '@ecoop.test') WHERE email IS NULL OR email = ''");
        echo "✅ Updated existing users with dummy emails.<br>";
    }
    
    // Verify
    $stmt = $pdo->query("DESCRIBE users");
    $final_cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('email', $final_cols)) {
        echo "<h1>🎉 SUCCESS: Database is ready.</h1>";
        echo "<p>You can now <a href='auth/register.php'>Sign Up</a>.</p>";
    } else {
        echo "<h1 style='color:red'>❌ FAILED to add column. Check permissions.</h1>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
