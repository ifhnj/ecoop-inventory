<?php
require_once __DIR__ . '/config/database.php';

echo "Seeding Transactions for TODAY (" . date('Y-m-d') . ")...\n";

$userStmt = $pdo->query("SELECT id FROM users LIMIT 1");
$userId = $userStmt->fetchColumn();

if (!$userId) {
     $pdo->exec("INSERT INTO users (username, password, role, full_name) VALUES ('admin', 'admin', 'admin', 'System Admin')");
     $userId = $pdo->lastInsertId();
}

$today = date('Y-m-d');

// 1. Create a Mixed Cart Sale (Goods + Photostat)
// (Logic below picks random goods and specific services)

// Get some products
// Get LOW COST products (Snacks, Stationery) to avoid huge totals
$products = $pdo->query("SELECT id, name, price_sale FROM products WHERE price_sale < 15 ORDER BY RAND() LIMIT 10")->fetchAll();

if (!$products) {
    die("No products found. Cannot seed transactions.\n");
}

// Transaction 1: Morning Sale (Runcit)
createTransaction($pdo, $products, 3, '2025-12-28 08:30:00');

// Transaction 2: Photostat Service (Simulated by finding a product or just using a placeholder ID if schema is loose, but schema is strict)
// Let's assume one of the products is 'Fotostat' or we just use product #1 and call it a day, 
// BUT the report relies on CATEGORY NAME to distinguish 'Fotostat'.
// So we need to ensure we hit a product in the "Services" category.
$serviceProd = $pdo->query("SELECT p.id, p.price_sale FROM products p JOIN categories c ON p.category_id = c.id WHERE c.name LIKE '%Service%' OR c.name LIKE '%Fotostat%' OR c.name LIKE '%Perkhidmatan%' LIMIT 1")->fetch();

if ($serviceProd) {
    // Transaction 3: High Photostat Usage (User request: Minimum RM30)
    // Target: RM30 - RM80
    $targetAmount = rand(30, 80);
    $price = $serviceProd['price_sale'] > 0 ? $serviceProd['price_sale'] : 0.10;
    
    $qty = ceil($targetAmount / $price);
    
    createTransaction($pdo, [$serviceProd], 1, '2025-12-28 10:45:00', (int)$qty); 
} else {
    echo "Warning: No Service/Fotostat product found. 'Fotostat' sales will be 0.\n";
}

// Transaction 4: Afternoon Snacks
createTransaction($pdo, $products, 2, '2025-12-28 14:15:00');

echo "Seeded transactions for today.\n";

function createTransaction($pdo, $availableProducts, $itemCount, $datetime, $forceQty = null) {
    global $userId;
    
    $reference = "POS-" . time() . "-" . rand(100,999);
    $items = [];
    $totalAmount = 0;

    // Pick random items
    for ($i = 0; $i < $itemCount; $i++) {
        $p = $availableProducts[array_rand($availableProducts)];
        $qty = $forceQty ?? rand(1, 5);
        $price = $p['price_sale'];
        $subtotal = $qty * $price;
        
        $items[] = [
            'product_id' => $p['id'],
            'qty' => $qty,
            'price' => $price,
            'subtotal' => $subtotal
        ];
        $totalAmount += $subtotal;
    }

    // Insert Transaction
    $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, total_amount, status, delivery_status, payment_method, created_at) VALUES ('out', ?, ?, ?, 'completed', 'delivered', 'Cash', ?)");
    $stmt->execute([$reference, $userId, $totalAmount, $datetime]);
    $transId = $pdo->lastInsertId();

    // Insert Items
    foreach ($items as $item) {
        $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$transId, $item['product_id'], $item['qty'], $item['price'], $item['subtotal']]);
    }
}
?>
