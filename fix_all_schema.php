<?php
require_once 'config/database.php';

try {
    echo "<h1>Starting Comprehensive Schema Repair...</h1>";

    // 1. TEACHERS TABLE
    echo "Checking 'teachers' table... ";
    $sql = "CREATE TABLE IF NOT EXISTS teachers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        room_name VARCHAR(50),
        phone VARCHAR(20),
        credit_balance DECIMAL(10,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "[OK]<br>";

    // 2. PHOTOSTAT DEBTS TABLE
    echo "Checking 'photostat_debts' table... ";
    $sql = "CREATE TABLE IF NOT EXISTS photostat_debts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        amount_paid DECIMAL(10,2) DEFAULT 0.00,
        temp_paid DECIMAL(10,2) DEFAULT 0.00,
        is_paid TINYINT(1) DEFAULT 0,
        copies INT DEFAULT 0,
        description VARCHAR(255),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "[OK]<br>";

    // 3. NAMETAG ORDERS TABLE
    echo "Checking 'nametag_orders' table... ";
    $sql = "CREATE TABLE IF NOT EXISTS nametag_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_name VARCHAR(100) NOT NULL,
        student_class VARCHAR(50) NOT NULL,
        form_level INT NOT NULL CHECK (form_level BETWEEN 1 AND 5),
        status ENUM('pending', 'submitted', 'received') DEFAULT 'pending',
        batch_id INT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "[OK]<br>";

    // 4. DEBTORS & GENERAL DEBTS (Lain-lain Hutang)
    echo "Checking 'debtors' table... ";
    $sql = "CREATE TABLE IF NOT EXISTS debtors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        type ENUM('student', 'teacher', 'staff', 'other') NOT NULL DEFAULT 'student',
        reference_info VARCHAR(255),
        phone VARCHAR(50),
        credit_balance DECIMAL(10,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "[OK]<br>";

    echo "Checking 'general_debts' table... ";
    $sql = "CREATE TABLE IF NOT EXISTS general_debts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        debtor_id INT NOT NULL,
        description VARCHAR(255) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        amount_paid DECIMAL(10,2) DEFAULT 0.00,
        is_paid TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (debtor_id) REFERENCES debtors(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "[OK]<br>";

    // 5. PRODUCT BUNDLES & EXTRA COLUMNS (Safety Net)
    echo "Checking 'product_bundles' table... ";
    $sql = "CREATE TABLE IF NOT EXISTS product_bundles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        parent_id INT NOT NULL,
        child_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        FOREIGN KEY (parent_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (child_id) REFERENCES products(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "[OK]<br>";

    // Check teacher columns again just in case (e.g. if table existed but was old)
    try {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN credit_balance DECIMAL(10,2) DEFAULT 0.00 AFTER room_name");
    } catch (Exception $e) { /* Ignore if exists */ }

    echo "<h3>All Systems Repaired!</h3>";
    echo "<p>Missing tables have been created.</p>";
    echo "<a href='index.php'>Go Home</a>";

} catch (PDOException $e) {
    die("<h3>FATAL ERROR:</h3> " . $e->getMessage());
}
?>
