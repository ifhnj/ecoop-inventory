<?php
// seed_dummy_data.php
// MASTER SEED SCRIPT (Consolidated)
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';

echo "<h2>🌱 Seeding COMPLETE Demo Data (Master Script)...</h2>";

// PHASE 1: CLEANUP
try {
    echo "<h3>Phase 1: Factory Reset...</h3>";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Added nametag_orders to the list
    $tables = ['users', 'suppliers', 'categories', 'products', 'transactions', 'transaction_items', 'teachers', 'photostat_debts', 'product_bundles', 'notifications', 'nametag_orders'];
    
    foreach ($tables as $t) {
        $pdo->exec("TRUNCATE TABLE $t");
    }
    echo "✅ All tables wiped clean.<br>";
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
} catch (PDOException $e) {
    die("<h3 style='color:red'>Cleanup Failed: " . $e->getMessage() . "</h3>");
}

// PHASE 2: INSERTION
try {
    echo "<h3>Phase 2: Population...</h3>";
    $pdo->beginTransaction();

    // 1. Users
    $password = password_hash('password123', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (full_name, username, email, password, role, status) VALUES 
        ('En. Karim (Koperasi)', 'staff_karim', 'karim@ecoop.com', '$password', 'staff', 'active'),
        ('Pn. Iffah (Koperasi)', 'staff_iffah', 'iffah@ecoop.com', '$password', 'staff', 'active'),
        ('Pn. Salmah (Admin)', 'admin_salmah', 'admin@ecoop.com', '$password', 'admin', 'active'),
        ('Kluang Stationers Sdn Bhd', 'supplier_kluang', 'kluang@stationery.com', '$password', 'supplier', 'active'),
        ('Pustaka Rakyat (Kluang)', 'supplier_pustaka', 'pustaka@stationery.com', '$password', 'supplier', 'active'),
        ('Syarikat Alat Tulis Chin Hwa', 'supplier_chinhwa', 'chinhwa@stationery.com', '$password', 'supplier', 'active')
    ");
    echo "✅ Users created (Staff, Admin, Suppliers).<br>";
    
    // 2. Suppliers Directory
    $supp_data = [
        ['Kluang Stationers Sdn Bhd', 'Pn. Zetty', '07-7723456', 'sales@kluangstationers.com', 'No 45, Jalan Dato Captain Ahmad, 86000 Kluang, Johor'],
        ['Pustaka Rakyat (Kluang)', 'Mr. Chong', '07-7718899', 'orders@pustakarakyat.my', 'Lot 12, Kluang Mall, Jalan Rambutan, 86000 Kluang, Johor'],
        ['Syarikat Alat Tulis Chin Hwa', 'Mr. Chin', '019-7654321', 'chinhwa.stationery@gmail.com', 'No 8, Jalan Manggis, 86000 Kluang, Johor']
    ];
    foreach ($supp_data as $sd) {
        $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)")->execute($sd);
    }

    // 3. Categories
    $cats = ['Alat Tulis (Stationery)', 'Buku Latihan (Exercise Books)', 'Minuman & Makanan', 'Pakaian Sukan (Uniform)'];
    foreach ($cats as $c) $pdo->exec("INSERT INTO categories (name) VALUES ('$c')");
    $cat_ids = $pdo->query("SELECT id, name FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Retrieve Key IDs
    $c_stat = $cat_ids['Alat Tulis (Stationery)'] ?? 1;
    $c_book = $cat_ids['Buku Latihan (Exercise Books)'] ?? 2;
    $c_food = $cat_ids['Minuman & Makanan'] ?? 3;
    $c_sport = $cat_ids['Pakaian Sukan (Uniform)'] ?? 4;
    
    $s_kluang = $pdo->query("SELECT id FROM suppliers WHERE name LIKE 'Kluang%'")->fetchColumn();
    $s_pustaka = $pdo->query("SELECT id FROM suppliers WHERE name LIKE 'Pustaka%'")->fetchColumn();
    $s_chinhwa = $pdo->query("SELECT id FROM suppliers WHERE name LIKE 'Syarikat%'")->fetchColumn();
    
    $u_klu = $pdo->query("SELECT id FROM users WHERE username='supplier_kluang'")->fetchColumn();
    $u_pus = $pdo->query("SELECT id FROM users WHERE username='supplier_pustaka'")->fetchColumn();
    $u_chi = $pdo->query("SELECT id FROM users WHERE username='supplier_chinhwa'")->fetchColumn();

    // 4. Products
    $products = [
        ['Pilot G2 Gel Pen (Blue)', 'PEN-G2-BLU', $c_stat, 3.20, 4.50, 120, $s_kluang],
        ['Pilot G2 Gel Pen (Black)', 'PEN-G2-BLK', $c_stat, 3.20, 4.50, 8, $s_kluang], // Low Stock!
        ['Buncho Oil Pastels (12 Cols)', 'ART-BUN-12', $c_stat, 6.50, 8.90, 40, $s_pustaka],
        ['Faber Castell 2B Pencil (Box)', 'PEN-2B-FB', $c_stat, 8.00, 12.00, 30, $s_chinhwa],
        ['Liquid Paper papermate', 'CORR-LIQ', $c_stat, 4.50, 6.00, 50, $s_kluang],
        ['Buku Latihan Garis Satu (80ms)', 'BK-LINE-80', $c_book, 0.80, 1.20, 500, $s_pustaka],
        ['Buku Nota Panjang (Log Book)', 'BK-LOG-L', $c_book, 2.50, 3.50, 200, $s_pustaka],
        ['Kertas A4 70gsm (IK Yellow)', 'P-A4-70', $c_stat, 11.50, 14.00, 5, $s_chinhwa], // Low Stock!
        ['Air Mineral Desa (500ml)', 'DRK-DESA-500', $c_food, 0.60, 1.00, 100, null],
        ['Mechanical Pencil Rotring', 'PENCIL-M-ROT', $c_stat, 12.50, 18.00, 15, $s_kluang]
    ];
    
    foreach ($products as $p) {
        $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute($p);
    }
    
    // Uniforms (Loop)
    $sizes = ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL'];
    $uniforms = [
        ['name' => 'T-Shirt Rumah Temenggong', 'code' => 'TS-TEM'],
        ['name' => 'T-Shirt Rumah Bendahara', 'code' => 'TS-BEN'],
        ['name' => 'T-Shirt Rumah Laksamana', 'code' => 'TS-LAK'],
        ['name' => 'T-Shirt Rumah Perwira', 'code' => 'TS-PER'],
        ['name' => 'T-Shirt Excellent', 'code' => 'TS-EXC'],
        ['name' => 'T-Shirt KRMJ (Student)', 'code' => 'TS-KRMJ-STU'],
        ['name' => 'T-Shirt KRMJ (Guru)', 'code' => 'TS-KRMJ-TCH'],
        ['name' => 'T-Shirt KRMJ (Muslimah)', 'code' => 'TS-KRMJ-MUS'],
        ['name' => 'T-Shirt Form 6 (Pra-U)', 'code' => 'TS-F6'],
        ['name' => 'Seluar Sukan Tracksuit', 'code' => 'SLR-TRK']
    ];
    foreach ($uniforms as $u) {
        foreach ($sizes as $size) {
            $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute(["{$u['name']} - Size $size", "{$u['code']}-$size", $c_sport, 15.00, 22.00, rand(5,50), null]);
        }
    }
    echo "✅ Products Inventory populated.<br>";

    // 5. Transactions
    // Mix of Completed (History) and Pending (Actionable)
    $orders = [
        // Supplier: Kluang
        [$u_klu, 'PO-KLG-101', 'pending', 'pending', 'Restock Pen Pilot G2 (Urgent)', 350.00],
        [$u_klu, 'PO-KLG-102', 'completed', 'delivered', 'Monthly Stationery Supply', 1200.00],
        [$u_klu, 'PO-KLG-103', 'completed', 'shipped', 'Custom Order: Mechanical Pencils', 450.00],
        // Supplier: Pustaka
        [$u_pus, 'PO-PUS-201', 'pending', 'shipped', 'Exercise Books Form 4 (Late)', 500.00],
        [$u_pus, 'PO-PUS-202', 'completed', 'delivered', 'Log Books Replenishment', 800.00],
        // Supplier: Chin Hwa
        [$u_chi, 'PO-CHN-301', 'completed', 'delivered', 'Art Supplies Buncho', 300.00]
    ];
    
    foreach ($orders as $od) {
        $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, status, delivery_status, notes, total_amount, created_at) VALUES ('in', ?, ?, ?, ?, ?, ?, NOW() - INTERVAL " . rand(1,30) . " DAY)")
            ->execute([$od[1], $od[0], $od[2], $od[3], $od[4], $od[5]]);
    }
    echo "✅ Transactions synced with Suppliers.<br>";

    // 6. Nametags
    $classes_lower = ['UM', 'UKM', 'USM', 'UTM']; 
    $classes_upper = ['STA', 'STB', 'STC'];   
    $names = ['AHMAD IDHAM', 'SITI NURHALIZA', 'CHONG WEI FENG', 'DEIVAN MUTHU', 'NUR AMIRA', 'HAFIZ ROSLI', 'LEE ZII JIA'];
    
    for ($i = 0; $i < 30; $i++) {
        $form = rand(1, 5);
        $name = $names[array_rand($names)];
        $class = ($form <= 3) ? $classes_lower[array_rand($classes_lower)] : $classes_upper[array_rand($classes_upper)];
        $pdo->prepare("INSERT INTO nametag_orders (student_name, student_class, form_level, status, created_at) VALUES (?, ?, ?, 'pending', NOW() - INTERVAL ? DAY)")
            ->execute(["$name BIN ABU", "$form $class", $form, rand(0, 10)]);
    }
    echo "✅ Nametag orders created.<br>";

    // 7. Notifications (For Suppliers)
    $pdo->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, 'New Purchase Order #PO-KLG-101 Received. Please confirm.', 0, NOW())")
        ->execute([$u_klu]);
    $pdo->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, 'Urgent: Stock for Pilot G2 Black is critical.', 0, NOW() - INTERVAL 1 HOUR)")
        ->execute([$u_klu]);
    $pdo->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, 'Payment for PO-KLG-102 has been processed.', 1, NOW() - INTERVAL 2 DAY)")
        ->execute([$u_klu]);
        
    echo "✅ Notifications sent to Suppliers.<br>";

    $pdo->commit();
    echo "<h1>🎉 ALL SYSTEMS SEEDED & TALLY!</h1>";

} catch (Exception $e) {
    if($pdo->inTransaction()) $pdo->rollBack();
    die("<h1 style='color:red'>FAILED: " . $e->getMessage() . "</h1>");
}
?>
