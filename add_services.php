<?php
// add_services.php
require_once 'config/database.php';

echo "<h2>🖨️ Adding Services (Photostat & Laminating)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Create Category
    $cat_name = 'Perkhidmatan (Services)';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat = $stmt->fetch();
    
    if (!$cat) {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
    } else {
        $cat_id = $cat['id'];
    }

    // 2. Service Items List
    // [Name, SKU, Sale Price, Cost Price, Description]
    // Note: Stock set to 10000 to represent "Unlimited" service capacity for now
    
    $services = [
        // FOTOSTAT
        [
            'Servis Fotostat (1 Muka)', 
            'SVC-PHOTO-1S', 
            0.10, 
            0.05 // Ink + Paper cost
        ],
        [
            'Servis Fotostat (2 Muka - Depan Belakang)', 
            'SVC-PHOTO-2S', 
            0.20, 
            0.10 
        ],
        [
            'Servis Fotostat (Kertas Lukisan Sendiri)', 
            'SVC-PHOTO-DRAW-OWN', 
            0.20, 
            0.05 // Ink only
        ],
        [
            'Servis Fotostat (Kertas Lukisan Kedai)', 
            'SVC-PHOTO-DRAW-SHOP', 
            0.50, 
            0.35 // Paper (0.30) + Service (0.05)
        ],
        
        // LAMINATING
        [
            'Servis Laminate (A4 Biasa)', 
            'SVC-LAM-A4', 
            1.00, 
            0.50 // Plastic cost
        ],
        [
            'Servis Laminate (Plastik Sendiri)', 
            'SVC-LAM-OWN', 
            0.50, 
            0.05 // Heat/Electric cost?
        ]
    ];

    $count = 0;
    foreach ($services as $svc) {
        $name = $svc[0];
        $sku = $svc[1];
        $price = $svc[2];
        $cost = $svc[3];
        
        // Check if exists
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);
        
        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, 10000, NULL)");
            $stmt->execute([$name, $sku, $cat_id, $cost, $price]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Successfully Added $count Services!</h3>";
    echo "<p>Category: <strong>$cat_name</strong></p>";
    echo "<p>Go to <a href='transactions/stock_out.php'>POS</a> to check.</p>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
