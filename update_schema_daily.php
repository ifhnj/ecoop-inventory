<?php
// update_schema_daily.php
require_once 'config/database.php';

try {
    // 1. Create table daily_sales_log
    $pdo->exec("CREATE TABLE IF NOT EXISTS daily_sales_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        date DATE NOT NULL,
        total_sales DECIMAL(10,2) DEFAULT 0.00,
        sales_goods DECIMAL(10,2) DEFAULT 0.00,
        sales_photostat DECIMAL(10,2) DEFAULT 0.00,
        salary_taken DECIMAL(10,2) DEFAULT 0.00,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "✅ Table 'daily_sales_log' ready.<br>";

    // 2. Ensure Category exists
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute(['Perkhidmatan (Services)']);
    $cat_id = $stmt->fetchColumn();

    if (!$cat_id) {
        $pdo->exec("INSERT INTO categories (name) VALUES ('Perkhidmatan (Services)')");
        $cat_id = $pdo->lastInsertId();
        echo "✅ Category 'Perkhidmatan (Services)' created.<br>";
    }

    // 3. Ensure Product exists
    $stmt = $pdo->prepare("SELECT id FROM products WHERE name = ?");
    $stmt->execute(['Fotostat (Hitam Putih)']);
    $prod_id = $stmt->fetchColumn();

    if (!$prod_id) {
        $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute(['Fotostat (Hitam Putih)', 'SVC-PHOTO-BW', $cat_id, 0.05, 0.10, 99999, NULL]);
        echo "✅ Product 'Fotostat (Hitam Putih)' created.<br>";
    }

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
