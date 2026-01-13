<?php
// seed_pending_orders.php
require_once 'config/database.php';

echo "<h2>🚚 Seeding 3 Realistic Pending Orders...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Admin User
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    $admin_id = $stmt->fetchColumn() ?: 1;

    // 2. Get Some Products (exclude services)
    $products = $pdo->query("SELECT id, name, price_cost FROM products WHERE sku LIKE 'ST%' OR category_id IN (SELECT id FROM categories WHERE name LIKE '%Alat Tulis%') LIMIT 50")->fetchAll();
    
    if (count($products) < 5) {
        // Fallback if specific search fails
        $products = $pdo->query("SELECT id, name, price_cost FROM products LIMIT 50")->fetchAll();
    }

    $orders_data = [
        [
            'ref' => 'PO-DEC-' . rand(100, 999), 
            'date' => date('Y-m-d H:i:s'), // Today
            'status' => 'processing',
            'items_count' => 3
        ],
        [
            'ref' => 'PO-DEC-' . rand(100, 999), 
            'date' => date('Y-m-d H:i:s', strtotime('-1 day')), // Yesterday - Out for Delivery?
            'status' => 'out_for_delivery',
            'items_count' => 5
        ],
        [
            'ref' => 'PO-DEC-' . rand(100, 999), 
            'date' => date('Y-m-d H:i:s', strtotime('-2 days')), // 2 days ago - Shipped
            'status' => 'shipped',
            'items_count' => 2
        ]
    ];

    $insert_tx = $pdo->prepare("INSERT INTO transactions (user_id, type, total_amount, payment_method, status, delivery_status, reference_no, created_at) VALUES (?, 'in', 0, 'bank_transfer', 'pending', ?, ?, ?)");
    $insert_item = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
    $update_tx = $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?");

    foreach ($orders_data as $od) {
        // Create Transaction Header
        $insert_tx->execute([$admin_id, $od['status'], $od['ref'], $od['date']]);
        $tx_id = $pdo->lastInsertId();
        
        $total_amount = 0;
        $used_products = [];
        
        // Add Items
        for ($i = 0; $i < $od['items_count']; $i++) {
            // Pick unique product for this order
            do {
                $prod = $products[array_rand($products)];
            } while (in_array($prod['id'], $used_products));
            $used_products[] = $prod['id'];
            
            // Quantity: 5, 10, 15, 20
            $qty = rand(1, 4) * 5; 
            
            $subtotal = $prod['price_cost'] * $qty;
            
            $insert_item->execute([$tx_id, $prod['id'], $qty, $prod['price_cost'], $subtotal]);
            $total_amount += $subtotal;
            
            echo "Added {$prod['name']} (x$qty) to Order #$tx_id<br>";
        }
        
        // Update Total
        $update_tx->execute([$total_amount, $tx_id]);
        echo "<strong>Created Pending Order {$od['ref']} - Total: RM " . number_format($total_amount, 2) . "</strong><hr>";
    }

    $pdo->commit();
    echo "<h3>✅ Successfully added 3 Pending Orders!</h3>";
    echo "<br><a href='transactions/orders.php'>Go to Order Management</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
