<?php
// add_stationery_part3.php
require_once 'config/database.php';

echo "<h2>🗂️ Adding Heavy Stationery & Misc...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category 'Alat Tulis'
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Alat Tulis%' LIMIT 1");
    $stmt->execute();
    $cat = $stmt->fetch();
    $cat_stat = $cat['id'];
    
    // Get Category 'Fail & Kertas' if exists
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Fail%' LIMIT 1");
    $stmt->execute();
    $cat_file_res = $stmt->fetch();
    $cat_file = $cat_file_res ? $cat_file_res['id'] : $cat_stat;

    // 2. Define More Items
    // [Name, SKU, Sale Price, CategoryID]
    $items = [
        // FILES & FOLDERS
        ['ABBA Ring File (Black/Blue)', 'FILE-RING-ABBA', 8.50, $cat_file],
        ['Management File (Wire Clip)', 'FILE-MGMT-WIRE', 1.50, $cat_file],
        ['Pocket File (L-Shape) Clear', 'FILE-L-CLR', 0.80, $cat_file],
        ['Clear Holder (20 Pockets)', 'FILE-CH-20', 4.50, $cat_file],
        ['Clear Holder (40 Pockets)', 'FILE-CH-40', 8.50, $cat_file],
        ['Document Case (Plastic with Handle)', 'FILE-DOC-CASE', 12.00, $cat_file],
        
        // CALCULATORS (REMOVED)
        // ['Calculator Scientific (570 MS Style)', 'CALC-570-MS', 35.00, $cat_stat],
        // ['Calculator Scientific (570 ES Style)', 'CALC-570-ES', 55.00, $cat_stat],
        // ['Calculator Biasa (12 Digit)', 'CALC-STD-12', 15.00, $cat_stat],

        // ART & CRAFT EXTENSION
        ['Polystyrene Cutter (Battery Opp)', 'ART-POLY-CUT', 12.00, $cat_stat],
        ['Buncho Water Color (12 Warna)', 'ART-WC-12', 14.50, $cat_stat], // Updating price/SKU variant
        ['Buncho Water Color (18 Warna)', 'ART-WC-18', 21.50, $cat_stat],
        ['Poster Color (Set 12 Botol)', 'ART-PC-12', 25.00, $cat_stat],
        ['Berus Lukisan (Set 5 - Kecil)', 'ART-BRUSH-S', 4.50, $cat_stat],
        ['Berus Lukisan (Set 5 - Besar)', 'ART-BRUSH-L', 8.90, $cat_stat],
        ['Kertas Lukisan (Pack 20pcs)', 'ART-DRAW-20', 5.00, $cat_file],

        // PAPER & ENVELOPES
        ['Sampul Surat Putih (Panjang) - 10pcs', 'ENV-DL-10', 1.00, $cat_file],
        ['Sampul Surat Coklat A4', 'ENV-A4-BRN', 0.50, $cat_file],
        ['Sampul Surat Coklat A3', 'ENV-A3-BRN', 0.80, $cat_file],
        ['Graph Paper (50s)', 'PAPER-GRAPH', 3.50, $cat_file],
        ['Kertas Kajang (Test Pad) - Topline', 'PAPER-TEST-TOP', 4.50, $cat_file],

        // MISC
        ['Tali Leher (Lanyard) - Hitam', 'MISC-LAN-BLK', 2.00, $cat_stat],
        ['Tali Leher (Lanyard) - Biru', 'MISC-LAN-BLU', 2.00, $cat_stat],
        ['Card Holder (Soft Plastic)', 'MISC-CARD-S', 0.50, $cat_stat],
        ['Card Holder (Hard Plastic)', 'MISC-CARD-H', 1.50, $cat_stat],
        ['Getah Gelang (Packet Kecil)', 'MISC-RUBBER', 1.00, $cat_stat],
        ['Paku Tekan (Push Pin) - Warna', 'MISC-PIN-COL', 2.50, $cat_stat]
    ];

    $count = 0;
    foreach ($items as $item) {
        $name = $item[0];
        $sku = $item[1];
        $price = $item[2];
        $c_id = $item[3];
        $cost = $price * 0.70;

        // Check duplicate
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);

        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, 1, 'single')");
            $stmt->execute([$name, $sku, $c_id, $cost, $price, rand(5, 50)]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Added $count EXTRA Stationery Items!</h3>";
    echo "<ul><li>Files (Ring, Mgmt, Clear)</li><li>Calculators</li><li>Art Supplies</li><li>Envelopes</li></ul>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
