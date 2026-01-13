<?php
// setup_database.php

$host = 'localhost';
$db   = 'ecoop_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

// Connect to MySQL server first to create DB if not exists
try {
    $pdo = new PDO("mysql:host=$host;charset=$charset", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create Database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db`");
    echo "Database `$db` checked/created successfully.<br>";
    
    // Connect to the specific database
    $pdo->exec("USE `$db`");

    // 1. Users Table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        role ENUM('admin', 'staff') DEFAULT 'staff',
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table `users` created.<br>";

    // Insert Default Admin
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    if ($stmt->fetchColumn() == 0) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', $password, 'System Admin', 'admin']);
        echo "Default admin user created (User: admin, Pass: admin123).<br>";
    }

    // 2. Categories Table
    $sql = "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT
    )";
    $pdo->exec($sql);
    echo "Table `categories` created.<br>";

    // 3. Suppliers Table
    $sql = "CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        contact_person VARCHAR(100),
        phone VARCHAR(20),
        email VARCHAR(100),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table `suppliers` created.<br>";

    // 4. Products Table (Inventory)
    $sql = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sku VARCHAR(50) UNIQUE,
        name VARCHAR(100) NOT NULL,
        category_id INT,
        supplier_id INT,
        price_cost DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        price_sale DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        stock_quantity INT DEFAULT 0,
        low_stock_threshold INT DEFAULT 10,
        image_path VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    echo "Table `products` created.<br>";

    // 5. Transactions Table (The Source of Truth)
    $sql = "CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type ENUM('in', 'out', 'adjustment') NOT NULL,
        reference_no VARCHAR(50), 
        user_id INT,
        notes TEXT,
        total_amount DECIMAL(10, 2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )";
    $pdo->exec($sql);
    echo "Table `transactions` created.<br>";

    // 6. Transaction Items Table
    $sql = "CREATE TABLE IF NOT EXISTS transaction_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id INT,
        product_id INT,
        quantity INT NOT NULL,
        unit_price DECIMAL(10, 2) NOT NULL,
        subtotal DECIMAL(10, 2) NOT NULL,
        FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    )";
    $pdo->exec($sql);
    echo "Table `transaction_items` created.<br>";

    echo "<h3>System Initialization Complete!</h3>";
    echo "<p>You can now delete this file and <a href='auth/login.php'>Go to Login</a>.</p>";

} catch (PDOException $e) {
    die("DB ERROR: " . $e->getMessage());
}
?>
