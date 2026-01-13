<?php
// force_seed_products.php
require_once 'config/database.php';

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h1>📦 Force Replenishing Inventory Data...</h1>";

    // 1. CLEANUP HANDLED BY RESET SCRIPT
    // Just verifying Users exist
    $user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($user_count == 0) {
        // ... (existing admin/staff creation logic)
    }
    
    // Always re-insert the Basic Suppliers (Kluang/Pustaka/ChinHwa) as Users + Suppliers
    $password = password_hash('password123', PASSWORD_DEFAULT);
    
    // Define Basic Suppliers
    $basic_suppliers = [
        ['Kluang Stationers Sdn Bhd', 'supplier_kluang', 'kluang@stationery.com', 'Pn. Zetty', '07-7723456', 'No 45, Jalan Dato'],
        ['Pustaka Rakyat (Kluang)', 'supplier_pustaka', 'pustaka@stationery.com', 'Mr. Chong', '07-7718899', 'Lot 12, Kluang Mall'],
        ['Syarikat Alat Tulis Chin Hwa', 'supplier_chinhwa', 'chinhwa@stationery.com', 'Mr. Chin', '019-7654321', 'No 8, Jalan Manggis']
    ];
    
    $stmt_u = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, status) VALUES (?, ?, ?, '$password', 'supplier', 'active')");
    $stmt_s = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($basic_suppliers as $bs) {
        // Create User
        $stmt_u->execute([$bs[0], $bs[1], $bs[2]]);
        // Create Supplier Profile
        $stmt_s->execute([$bs[0], $bs[3], $bs[4], $bs[2], $bs[5]]);
    }
    echo "✅ Restored Basic Suppliers (Kluang, Pustaka, Chin Hwa).<br>";

    // 2. CATEGORIES & SUPPLIERS IDs
    // Ensure categories exist
    $cats = ['Alat Tulis (Stationery)', 'Buku Latihan (Exercise Books)', 'Minuman & Makanan', 'Pakaian Sukan (Uniform)'];
    foreach ($cats as $c) {
        $pdo->prepare("INSERT IGNORE INTO categories (name) VALUES (?)")->execute([$c]);
    }
    
    // Fetch IDs for linking
    $cat_ids = $pdo->query("SELECT name, id FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);
    $c_stat = $cat_ids['Alat Tulis (Stationery)'] ?? 1;
    $c_book = $cat_ids['Buku Latihan (Exercise Books)'] ?? 2;
    $c_food = $cat_ids['Minuman & Makanan'] ?? 3;
    $c_sport = $cat_ids['Pakaian Sukan (Uniform)'] ?? 4;

    // Fetch Supplier IDs (assuming they exist from the count=6)
    // If name doesn't exist, we fallback to NULL to avoid error
    function getSuppId($pdo, $pattern) {
        $stmt = $pdo->prepare("SELECT id FROM suppliers WHERE name LIKE ? LIMIT 1");
        $stmt->execute([$pattern]);
        return $stmt->fetchColumn() ?: null;
    }
    
    $s_kluang = getSuppId($pdo, 'Kluang%');
    $s_pustaka = getSuppId($pdo, 'Pustaka%');
    $s_chinhwa = getSuppId($pdo, 'Syarikat%');

    // 3. PRODUCTS
    // Truncate handled by reset script
    echo "Restoring Basic Products...<br>";
    
    $products = [
        ['Pilot G2 Gel Pen (Blue)', 'PEN-G2-BLU', $c_stat, 3.20, 4.50, 120, $s_kluang],
        ['Pilot G2 Gel Pen (Black)', 'PEN-G2-BLK', $c_stat, 3.20, 4.50, 8, $s_kluang],
        ['Buncho Oil Pastels (12 Cols)', 'ART-BUN-12', $c_stat, 6.50, 8.90, 40, $s_pustaka],
        ['Faber Castell 2B Pencil (Box)', 'PEN-2B-FB', $c_stat, 8.00, 12.00, 30, $s_chinhwa],
        ['Liquid Paper papermate', 'CORR-LIQ', $c_stat, 4.50, 6.00, 50, $s_kluang],
        ['Buku Latihan Garis Satu (80ms)', 'BK-LINE-80', $c_book, 0.80, 1.20, 500, $s_pustaka],
        ['Buku Nota Panjang (Log Book)', 'BK-LOG-L', $c_book, 2.50, 3.50, 200, $s_pustaka],
        ['Kertas A4 70gsm (IK Yellow)', 'P-A4-70', $c_stat, 11.50, 14.00, 5, $s_chinhwa],
        ['Mechanical Pencil Rotring', 'PENCIL-M-ROT', $c_stat, 12.50, 18.00, 15, $s_kluang]
    ];

    foreach ($products as $p) {
        $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute($p);
    }
    
    // Uniforms
    $sizes = ['S', 'M', 'L', 'XL', '2XL'];
    $uniforms = [
        ['T-Shirt Rumah Temenggong', 'TS-TEM'],
        ['T-Shirt Rumah Bendahara', 'TS-BEN'],
        ['T-Shirt Excellent', 'TS-EXC'],
        ['Seluar Sukan Tracksuit', 'SLR-TRK']
    ];
    foreach ($uniforms as $u) {
        foreach ($sizes as $size) {
            $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute(["{$u[0]} - Size $size", "{$u[1]}-$size", $c_sport, 15.00, 22.00, rand(5,50), null]);
        }
    }
    echo "✅ Products Restored.<br>";

    // 4. TRANSACTIONS
    // PATCH: Ensure schema has 'status' columns
    try {
        $colCheck = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'status'")->fetchColumn();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE transactions 
                ADD COLUMN status ENUM('pending', 'completed', 'cancelled') DEFAULT 'completed' AFTER total_amount,
                ADD COLUMN delivery_status ENUM('pending', 'shipped', 'delivered') DEFAULT NULL AFTER status,
                ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Cash' AFTER delivery_status
            ");
            echo "✅ Patched Transactions Schema (Added status columns).<br>";
        }
    } catch (Exception $e) { /* Ignore */ }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE transactions");
    $pdo->exec("TRUNCATE TABLE transaction_items");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "Restoring Transactions...<br>";

    // Get User IDs
    $u_klu = $pdo->query("SELECT id FROM users WHERE username='supplier_kluang'")->fetchColumn();
    $u_pus = $pdo->query("SELECT id FROM users WHERE username='supplier_pustaka'")->fetchColumn();

    if ($u_klu) {
        $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, status, delivery_status, notes, total_amount, created_at) VALUES ('in', 'PO-KLG-101', ?, 'pending', 'pending', 'Restock Pen Pilot', 350.00, NOW())")->execute([$u_klu]);
        $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, status, delivery_status, notes, total_amount, created_at) VALUES ('in', 'PO-KLG-102', ?, 'completed', 'delivered', 'Monthly Supply', 1200.00, NOW() - INTERVAL 5 DAY)")->execute([$u_klu]);
    }
    if ($u_pus) {
        $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, status, delivery_status, notes, total_amount, created_at) VALUES ('in', 'PO-PUS-201', ?, 'pending', 'shipped', 'Books Late', 500.00, NOW() - INTERVAL 1 DAY)")->execute([$u_pus]);
    }
    
    echo "✅ Transactions Restored.<br>";
    echo "<h2>DONE! Inventory Data Replenished.</h2>";
    echo "<a href='index.php'>Go Home</a>";

} catch (Exception $e) {
    echo "<h2 style='color:red'>ERROR: " . $e->getMessage() . "</h2>";
}
?>
