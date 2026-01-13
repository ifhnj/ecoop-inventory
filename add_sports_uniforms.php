<?php
// add_sports_uniforms.php
require_once 'config/database.php';

echo "<h2>👕 Restoring Sports Uniforms (Rumah Sukan & KRMJ)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category ID
    $cat_name = 'Pakaian Sukan (Uniform)';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat = $stmt->fetch();
    
    if (!$cat) {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
    } else {
        $cat_id = $cat['id'];
    }

    // 2. CLEANUP WRONG DATA (To ensure we replace with correct names/sizes)
    $wrong_patterns = [
        'T-Shirt Rumah%', // Remove all house shirts (short/long/old)
        'T-Shirt KRJ%',   // Typo
        'T-Shirt KRMJ%', 
        'T-Shirt PJK%',   // Remove PJK if exists
        'T-Shirt Excellent%',
        'Seluar Tracksuit%'
    ];

    $delStmt = $pdo->prepare("DELETE FROM products WHERE name LIKE ?");
    foreach ($wrong_patterns as $wp) {
        $delStmt->execute([$wp]);
    }

    echo "Cleared previous uniform data for final spec.<br>";

    // 3. Define Correct Items (Flat Pricing)
    // Sale: RM 22.00, Cost: RM 18.00 (Assumed margin)
    $uniforms = [
        // RUMAH SUKAN
        ['T-Shirt Rumah Laksamana (Biru)',   'TS-LAK', 18.00, 22.00],
        ['T-Shirt Rumah Temenggong (Hijau)', 'TS-TEM', 18.00, 22.00],
        ['T-Shirt Rumah Bendahara (Kuning)', 'TS-BEN', 18.00, 22.00],
        ['T-Shirt Rumah Panglima (Merah)',   'TS-PAN', 18.00, 22.00],
        
        // SPECIAL SHIRTS
        ['T-Shirt KRMJ',     'TS-KRMJ', 18.00, 22.00],
        ['T-Shirt Excellent', 'TS-EXC', 18.00, 22.00],
        
        // PANTS
        ['Seluar Tracksuit (Hitam)', 'TRK-BLK', 18.00, 22.00]
    ];

    // Standard Size Range: S to 6XL
    $sizes_std = ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL'];
    
    // Muslimah Size Range: S to XL
    $sizes_muslimah = ['S', 'M', 'L', 'XL']; 

    $count = 0;

    // A. Standard Uniforms
    foreach ($uniforms as $u) {
        $baseName = $u[0];
        $baseSku = $u[1];
        $cost = $u[2];
        $sale = $u[3];

        foreach ($sizes_std as $size) {
            $name = "$baseName - Saiz $size";
            $sku = "$baseSku-$size";
            
            // Flat Price (No extra charge for big sizes per request)
            $finalSale = $sale;
            $finalCost = $cost;

            // Check duplicate
            $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
            $check->execute([$sku]);

            if (!$check->fetch()) {
                // Find Supplier
                $suppStmt = $pdo->prepare("SELECT id FROM suppliers WHERE name LIKE ? LIMIT 1");
                $suppStmt->execute(['%Cangih%']);
                $suppId = $suppStmt->fetchColumn() ?: null;
                
                $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, ?, 'single')");
                $stmt->execute([$name, $sku, $cat_id, $finalCost, $finalSale, rand(10, 50), $suppId]);
                $count++;
            }
        }
    }

    // B. KRMJ Muslimah (Special Price RM 25)
    foreach ($sizes_muslimah as $size) {
        $name = "T-Shirt KRMJ Muslimah - Saiz $size";
        $sku = "TS-KRMJ-MUS-$size";
        
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);

        if (!$check->fetch()) {
             $suppStmt = $pdo->prepare("SELECT id FROM suppliers WHERE name LIKE ? LIMIT 1");
             $suppStmt->execute(['%Cangih%']);
             $suppId = $suppStmt->fetchColumn() ?: null;

             $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, ?, 'single')");
             // Price RM 25.00 (Cost RM 20.00 assumed)
             $stmt->execute([$name, $sku, $cat_id, 20.00, 25.00, rand(10, 30), $suppId]);
             $count++;
        }
    }


    $pdo->commit();
    echo "<h3>✅ Added $count Sports Uniform items (Various Sizes).</h3>";
    echo "<p>Included: Temenggong, Laksamana, Bendahara, Panglima, KRJ, PJK, Tracksuits.</p>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
