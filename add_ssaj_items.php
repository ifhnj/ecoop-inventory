<?php
// add_ssaj_items.php
require_once 'config/database.php';

echo "<h2>📦 Adding SSAJ Inventory Items...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Ensure Categories Exist
    $new_cats = ['Cenderahati (Souvenirs)', 'Keperluan Diri (Personal Care)', 'Fail & Kertas (Files & Paper)'];
    foreach ($new_cats as $nc) {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $stmt->execute([$nc]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$nc]);
        }
    }
    
    // Refresh Cat IDs
    $cat_ids = $pdo->query("SELECT name, id FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Mapping helpers
    $c_stat = $cat_ids['Alat Tulis (Stationery)'];
    $c_book = $cat_ids['Buku Latihan (Exercise Books)'];
    $c_souv = $cat_ids['Cenderahati (Souvenirs)'];
    $c_self = $cat_ids['Keperluan Diri (Personal Care)'];
    $c_file = $cat_ids['Fail & Kertas (Files & Paper)'];
    $c_unif = $cat_ids['Pakaian Sukan (Uniform)'];
    $c_act = $cat_ids['Buku Aktiviti (Activity Books)'] ?? $c_book;

    // 2. Product List
    // Format: [Name, Price, CategoryID]
    $items = [
        // --- STATIONERY (PEN/PENCIL) ---
        ['Correction Tape', 2.50, $c_stat],
        ['Pen M&G (Merah)', 1.80, $c_stat],
        ['Pen M&G (Biru)', 1.80, $c_stat],
        ['Pen M&G (Hitam)', 1.80, $c_stat],
        ['Pen M&G (Purple)', 1.80, $c_stat],
        ['Pen M&G (Oren)', 1.80, $c_stat],
        ['Pen M&G (Hijau)', 1.80, $c_stat],
        ['Refill Pen M&G (Merah)', 0.80, $c_stat],
        ['Refill Pen M&G (Biru)', 0.80, $c_stat],
        ['Refill Pen M&G (Hitam)', 0.80, $c_stat],
        ['Refill Pen M&G (Lain-lain)', 0.80, $c_stat],
        ['Marker Pen PILOT (Hitam)', 5.60, $c_stat],
        ['Marker Pen PILOT (Biru)', 5.60, $c_stat],
        ['Marker Pen PILOT (Merah)', 5.60, $c_stat],
        ['Refill Marker PILOT (Hitam)', 3.50, $c_stat],
        ['Refill Marker PILOT (Biru)', 3.50, $c_stat],
        ['Refill Marker PILOT (Merah)', 3.50, $c_stat],
        ['Pen Pilot G2 (Hitam/Biru)', 4.80, $c_stat], // "Mahal sikit dari M&G"
        ['Pen Nikko (Ekonomi)', 1.00, $c_stat], // "Paling murah"
        ['Highlighter Stabilo (Kuning)', 3.00, $c_stat],
        ['Highlighter Stabilo (Pink)', 3.00, $c_stat],
        ['Pensil Warna (Set Kecil 12L)', 5.50, $c_stat],
        ['Pemadam Faber Castell', 0.80, $c_stat],
        ['Pembaris Panjang (30cm)', 1.20, $c_stat],
        ['Pembaris Pendek (15cm)', 0.60, $c_stat],
        ['Sharpener (Pengasah)', 1.00, $c_stat],
        
        // --- ART & CRAFT ---
        ['Gam UHU (Tiub Kecil)', 3.50, $c_stat],
        ['Gam Cair (Liquid Glue)', 1.20, $c_stat],
        ['Glue Stick', 2.20, $c_stat],
        ['Selotape Kecil', 0.80, $c_stat],
        ['Selotape Besar', 2.50, $c_stat],
        ['Double Sided Tape', 2.50, $c_stat],
        ['Duct Tape (Hitam)', 4.50, $c_stat],
        ['Masking Tape', 3.00, $c_stat],
        ['Water Colour (Buncho 6W)', 6.50, $c_stat],
        ['Water Colour Palette', 1.00, $c_stat],
        ['Brush Set (3pcs)', 3.50, $c_stat],
        ['Jangka Lukis (Compass)', 3.50, $c_stat],
        ['Protractor', 1.20, $c_stat],
        ['Set Geometri (Math Set)', 6.50, $c_stat],
        
        // --- PAPERS & FILES ---
        ['Kertas Mahjong', 0.60, $c_file],
        ['Kertas Manila', 0.60, $c_file],
        ['Sugar Paper', 0.60, $c_file],
        ['Kertas Warna (1 keping)', 0.10, $c_file],
        ['Kertas Warna (Set 20pcs)', 2.00, $c_file],
        ['Testpad SSAJ', 2.50, $c_file],
        ['Fail Plastik', 1.20, $c_file],
        ['Fail Poket (L)', 1.00, $c_file],
        ['Fail Sijil', 1.50, $c_file],
        ['Pembalut Buku (Plastik)', 0.80, $c_file],
        ['Pembalut Hadiah', 1.50, $c_file],
        ['Kad Ucapan (Greeting Card)', 2.00, $c_file],
        ['Penanda Buku (Bookmark)', 0.50, $c_file],

        // --- BOOKS ---
        ['Buku Tulis Panjang (Logo Sekolah)', 2.50, $c_book],
        ['Buku Penulisan BM', 2.50, $c_book],
        ['Buku Penulisan English', 2.50, $c_book],
        ['Buku Kotak (Matematik)', 2.50, $c_book],
        ['Buku Garis Satu (Kecil)', 1.20, $c_book],
        ['Buku PAJSK', 3.50, $c_book],
        ['Buku PAFA', 5.20, $c_act],

        // --- PERSONAL CARE ---
        ['Tisu Kecil (Pocket)', 0.50, $c_self],
        ['Tisu Besar (Box/Pack)', 1.50, $c_self],
        ['Menstrual Pad (Keping)', 0.50, $c_self],
        ['Hansaplast (Plaster)', 0.10, $c_self],

        // --- SOUVENIRS / UNIFORM ---
        ['Cawan Logo SSAJ', 10.00, $c_souv],
        ['Set Tuala + Beg SSAJ', 12.00, $c_souv],
        ['Beg Logo SSAJ (Kecil)', 2.00, $c_souv],
        ['Beg Logo SSAJ (Besar)', 3.00, $c_souv]
    ];

    $count = 0;
    foreach ($items as $item) {
        $name = $item[0];
        $price_sale = $item[1];
        $cat_id = $item[2];
        $price_cost = $price_sale * 0.70; // Estimate logic
        
        // Generate SKU: CAT-XXX
        // Simple hash or count? Let's use clean abbreviations
        $prefix = strtoupper(substr(str_replace(' ', '', $name), 0, 3));
        $sku = $prefix . "-" . rand(100, 999);
        
        // Check duplicate name
        $check = $pdo->prepare("SELECT id FROM products WHERE name = ?");
        $check->execute([$name]);
        
        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            // Random stock 20-50, Supplier ID 1 (Kluang) for now
            $stmt->execute([$name, $sku, $cat_id, $price_cost, $price_sale, rand(20, 100), 1]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Successfully Added $count New Items for SSAJ!</h3>";
    echo "<p>Go to <a href='transactions/stock_out.php'>POS System</a> to sell these items.</p>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
