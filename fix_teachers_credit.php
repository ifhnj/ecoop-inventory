<?php
// fix_teachers_credit.php
require_once 'config/database.php';

try {
    echo "Checking schema...<br>";
    $stmt = $pdo->query("DESCRIBE teachers");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (in_array('credit_balance', $columns)) {
        echo "✅ 'credit_balance' column ALREADY EXISTS.<br>";
    } else {
        echo "⚠️ Column missing. Attempting to add...<br>";
        $pdo->exec("ALTER TABLE teachers ADD COLUMN credit_balance DECIMAL(10,2) DEFAULT 0.00 AFTER room_name");
        echo "✅ SUCCESS: Added 'credit_balance' column.<br>";
    }

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
