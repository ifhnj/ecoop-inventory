<?php
// add_more_stationery.php
require_once 'config/database.php';

echo "<h2>🖇️ Expanding Stationery Inventory...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category 'Alat Tulis'
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Alat Tulis%' LIMIT 1");
    $stmt->execute();
    $cat = $stmt->fetch();
    
    if (!$cat) {
        // Fallback
        $pdo->prepare("INSERT INTO categories (name) VALUES ('Alat Tulis (Stationery)')")->execute();
        $cat_id = $pdo->lastInsertId();
    } else {
        $cat_id = $cat['id'];
    }

    // 2. Define New Items
    // [Name, SKU, Sale Price]
    $new_items = [
        // Staplers & Staples
        ['Stapler MAX HD-10 (Small)', 'STP-HD10', 4.50],
        ['Stapler MAX HD-50 (Medium)', 'STP-HD50', 12.50],
        ['Stapler MAX HD-3 (Large 24/6)', 'STP-HD3', 25.00],
        
        ['Ubat Stapler No.10 (Box)', 'STP-REF-10', 0.80],
        ['Ubat Stapler No.3 (24/6) (Box)', 'STP-REF-3', 1.20],
        
        // Clips & Binders
        ['Binder Clip 19mm (Kotak 12s)', 'CLIP-BIND-19', 2.50],
        ['Binder Clip 25mm (Kotak 12s)', 'CLIP-BIND-25', 3.50],
        ['Binder Clip 32mm (Kotak 12s)', 'CLIP-BIND-32', 4.50],
        ['Binder Clip 41mm (Kotak 12s)', 'CLIP-BIND-41', 5.50],
        ['Binder Clip 51mm (Kotak 12s)', 'CLIP-BIND-51', 7.50],
        ['Paper Clip (Kecil - Box)', 'CLIP-PAP-S', 1.50],
        ['Paper Clip (Jumbo - Box)', 'CLIP-PAP-L', 2.50],
        
        // Cutting Tools
        ['Gunting Kanak-kanak (Safety)', 'SCISSOR-S', 2.50],
        ['Gunting Pejabat (Medium)', 'SCISSOR-M', 4.50],
        ['Gunting Besar (Large)', 'SCISSOR-L', 6.50],
        ['Pisau Pemotong (Cutter Small)', 'CUTTER-S', 1.20],
        ['Pisau Pemotong (Cutter Large)', 'CUTTER-L', 2.50],
        ['Blade Refill (Small)', 'BLADE-S', 0.80],
        ['Blade Refill (Large)', 'BLADE-L', 1.50],
        
        // Adhesives
        ['Cellophane Tape (Transparent)', 'TAPE-CLR', 1.20],
        ['Masking Tape 24mm', 'TAPE-MSK-24', 2.50],
        ['Double Sided Foam Tape', 'TAPE-FOAM', 3.50],
        ['Glue Stick Besar (25g)', 'GLUE-STK-L', 3.50],
        
        // Whiteboard / Markers
        ['Whiteboard Marker (Hitam)', 'MARK-WB-BLK', 2.50],
        ['Whiteboard Marker (Biru)', 'MARK-WB-BLU', 2.50],
        ['Whiteboard Marker (Merah)', 'MARK-WB-RED', 2.50],
        ['Permanent Marker (Hitam)', 'MARK-PERM-BLK', 2.50],
        ['Permanent Marker (Biru)', 'MARK-PERM-BLU', 2.50],
        ['Whiteboard Duster (Magnetic)', 'WB-DUSTER', 3.00],
        
        // Others
        ['Paku Tekan (Thumb Tacks)', 'TACK-BOX', 1.20],
        ['Puncher 2 Lubang (Medium)', 'PUNCH-M', 8.50]
    ];

    $count = 0;
    foreach ($new_items as $item) {
        $name = $item[0];
        $sku = $item[1];
        $price = $item[2];
        $cost = $price * 0.65; // Margin estimate

        // Check duplicate
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);

        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, 1, 'single')");
            $stmt->execute([$name, $sku, $cat_id, $cost, $price, rand(10, 60)]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Added $count Additional Stationery Items!</h3>";
    echo "<ul><li>Staplers (Small, Med, Large)</li><li>Binder Clips (All sizes)</li><li>Scissors, Cutters, Tapes, Markers...</li></ul>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
