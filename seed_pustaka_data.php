<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Seeding Pustaka Rakyat Data</h1>";

$supplier_id = 1;
// Fetch Pustaka Products
$stmt = $pdo->query("SELECT id, name, price_cost FROM products WHERE supplier_id = $supplier_id");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($products)) die("No products found for Supplier ID $supplier_id");

// Helper to create order
function createOrder($pdo, $supplier_id, $products, $status, $delivery_status, $days_ago, $user_id=1) {
    // Generate Ref
    $date = date('Ymd', strtotime("-$days_ago days"));
    $rand = rand(100, 999);
    $ref = "PO-$date-$rand";
    
    // Create Transaction
    $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, total_amount, created_at, updated_at) VALUES ('in', ?, ?, ?, ?, ?, 0, DATE_SUB(NOW(), INTERVAL ? DAY), DATE_SUB(NOW(), INTERVAL ? DAY))");
    $stmt->execute([$ref, $user_id, $supplier_id, $status, $delivery_status, $days_ago, $days_ago]);
    $tid = $pdo->lastInsertId();
    
    // Add Items (1-3 random items)
    $total = 0;
    $num_items = rand(1, 3);
    for ($i=0; $i<$num_items; $i++) {
        $p = $products[array_rand($products)];
        $qty = rand(5, 20);
        $sub = $qty * $p['price_cost'];
        
        $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)")
            ->execute([$tid, $p['id'], $qty, $p['price_cost'], $sub]);
            
        $total += $sub;
    }
    
    // Update Total
    $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?")->execute([$total, $tid]);
    
    // Create Notification
    $msg = "New Purchase Order Received: $ref. Please review and process.";
    // Get Supplier User ID
    $s_uid = $pdo->query("SELECT user_id FROM suppliers WHERE id = $supplier_id")->fetchColumn();
    
    // Only verify if not completed (to avoid spamming historical data notifications)
    if ($delivery_status !== 'delivered') {
        $pdo->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, DATE_SUB(NOW(), INTERVAL ? DAY))")
            ->execute([$s_uid, $msg, $days_ago]);
    }
    
    return "$ref ($delivery_status)";
}

// 1. Create PENDING Orders (Recent, 0-2 days ago)
echo "<h3>Creating Pending Orders...</h3>";
echo createOrder($pdo, $supplier_id, $products, 'pending', 'pending', 0) . "<br>";
echo createOrder($pdo, $supplier_id, $products, 'pending', 'pending', 1) . "<br>";

// 2. Create PROCESSING Orders (3-5 days ago)
echo "<h3>Creating Processing Orders...</h3>";
echo createOrder($pdo, $supplier_id, $products, 'pending', 'processing', 3) . "<br>";
echo createOrder($pdo, $supplier_id, $products, 'pending', 'shipped', 4) . "<br>";

// 3. Create COMPLETED Orders (History, 10-20 days ago)
echo "<h3>Creating Completed History...</h3>";
echo createOrder($pdo, $supplier_id, $products, 'completed', 'delivered', 15) . "<br>";
echo createOrder($pdo, $supplier_id, $products, 'completed', 'delivered', 20) . "<br>";
echo createOrder($pdo, $supplier_id, $products, 'completed', 'delivered', 25) . "<br>";

echo "<hr>✅ done! Pustaka Rakyat dashboard should now look busy.";
?>
