<?php
// add_stationery_part4.php
require_once 'config/database.php';

echo "<h2>✏️ Adding Pencils & Erasers...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category 'Alat Tulis'
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Alat Tulis%' LIMIT 1");
    $stmt->execute();
    $cat = $stmt->fetch();
    $cat_id = $cat ? $cat['id'] : 1;

    // 2. Define Items
    $items = [
        // MECHANICAL PENCILS
        ['Mechanical Pencil Pilot Rexgrip (0.5mm)', 'MP-PILOT-05', 3.50],
        ['Mechanical Pencil Pilot Rexgrip (0.7mm)', 'MP-PILOT-07', 3.50],
        ['Mechanical Pencil Stabilo (0.5mm)', 'MP-STABILO-05', 2.80],
        ['Mechanical Pencil (Murah/Ekonomi)', 'MP-ECO', 1.50],
        
        // LEADS (UBAT PENCIL)
        ['Ubat Pencil Pilot 2B (0.5mm)', 'LEAD-PILOT-05', 1.50],
        ['Ubat Pencil Pilot 2B (0.7mm)', 'LEAD-PILOT-07', 1.50],
        ['Ubat Pencil Stabilo 2B (0.5mm)', 'LEAD-STAB-05', 1.20],
        ['Ubat Pencil 2B (Ekonomi)', 'LEAD-ECO', 0.80],

        // 2B PENCILS (BOXES & LOOSE)
        ['Pensil 2B Nikko 555 (Satu)', 'PEN-2B-NIKKO-1', 0.60],
        ['Pensil 2B Nikko 555 (Kotak 12)', 'PEN-2B-NIKKO-BOX', 6.50],
        ['Pensil 2B Stabilo Exam Grade (Satu)', 'PEN-2B-STAB-1', 1.00],
        ['Pensil 2B Stabilo Exam Grade (Kotak 12)', 'PEN-2B-STAB-BOX', 10.00],
        ['Set Pensil Stabilo (2B + Eraser + Sharpener)', 'SET-STABILO-EXAM', 5.50],

        // ERASERS (STABILO)
        ['Pemadam Stabilo (Putih - Kecil)', 'ERASER-STAB-WS', 0.60],
        ['Pemadam Stabilo (Putih - Besar)', 'ERASER-STAB-WL', 1.20],
        ['Pemadam Stabilo (Hitam - Besar)', 'ERASER-STAB-BL', 1.20] // Adding specific large variant
    ];

    $count = 0;
    foreach ($items as $item) {
        $name = $item[0];
        $sku = $item[1];
        $price = $item[2];
        $cost = $price * 0.60;

        // Check duplicate
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);

        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, 1, 'single')");
            $stmt->execute([$name, $sku, $cat_id, $cost, $price, rand(20, 100)]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Added $count Pencils & Erasers!</h3>";
    echo "<ul><li>Mechanical Pencils (Pilot/Stabilo)</li><li>Leads (Ubat)</li><li>Nikko/Stabilo 2B</li></ul>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
