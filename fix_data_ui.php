<?php
require_once __DIR__ . '/config/database.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$message = "";
try {
    // 1. CLEANUP
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE transaction_items");
    $pdo->exec("TRUNCATE TABLE transactions");
    $pdo->exec("TRUNCATE TABLE daily_sales_log");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    $message .= "✅ Old Data Cleared.<br>";

    // 2. SEED DETAILED HISTORY (30 Days)
    // Inline logic for guaranteed execution
    $startDate = new DateTime('-30 days');
    $endDate = new DateTime('yesterday');
    $period = new DatePeriod($startDate, new DateInterval('P1D'), $endDate);
    
    // Get/Create User
    $userStmt = $pdo->query("SELECT id FROM users LIMIT 1");
    $userId = $userStmt->fetchColumn();
    if (!$userId) {
        $pdo->exec("INSERT INTO users (username, password, role, full_name) VALUES ('admin', 'admin', 'admin', 'System Admin')");
        $userId = $pdo->lastInsertId();
    }

    // Pre-fetch products to avoid queries inside loop
    $cheapProds = $pdo->query("SELECT id, name, price_sale FROM products WHERE price_sale < 15")->fetchAll(PDO::FETCH_ASSOC);
    $serviceProd = $pdo->query("SELECT p.id, p.price_sale FROM products p JOIN categories c ON p.category_id = c.id WHERE c.name LIKE '%Service%' OR c.name LIKE '%Foto%' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

    $histCount = 0;
    $transCount = 0;

    foreach ($period as $date) {
        $currDate = $date->format('Y-m-d');
        if ($date->format('N') >= 6) { 
            // Weekends: Maybe closed or very few sales
            if(rand(1, 10) > 2) continue; // 80% chance closed
        }
        
        // Daily Targets
        $dailyTotal = 0;
        $dailyGoods = 0;
        $dailyPhoto = 0;
        
        $targetSales = rand(100, 400); // Target RM100 - RM400 per day
        $currentSales = 0;

        // Generate Transactions until Target is met
        while ($currentSales < $targetSales) {
            $isService = (rand(1, 10) > 6); // 40% chance service
            
            // Time logic (random time 8am - 5pm)
            $hour = rand(8, 16);
            $min = rand(0, 59);
            $time = sprintf("%s %02d:%02d:00", $currDate, $hour, $min);

            $items = [];
            $transTotal = 0;

            if ($isService && $serviceProd) {
                // Photostat Transaction
                $price = $serviceProd['price_sale'] > 0 ? $serviceProd['price_sale'] : 0.10;
                $qty = rand(5, 50);
                $sub = $qty * $price;
                
                $items[] = ['pid' => $serviceProd['id'], 'qty' => $qty, 'price' => $price, 'sub' => $sub];
                $transTotal += $sub;
                $dailyPhoto += $sub;
            } else if ($cheapProds) {
                // Goods Transaction
                $numItems = rand(1, 3);
                for($k=0; $k<$numItems; $k++) {
                    $p = $cheapProds[array_rand($cheapProds)];
                    $qty = rand(1, 2);
                    $sub = $qty * $p['price_sale'];
                    $items[] = ['pid' => $p['id'], 'qty' => $qty, 'price' => $p['price_sale'], 'sub' => $sub];
                    $transTotal += $sub;
                    $dailyGoods += $sub;
                }
            }

            if ($transTotal > 0) {
                // Insert Transaction
                $ref = "POS-" . $date->format('Ymd') . "-" . rand(1000, 9999);
                $tStmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, total_amount, status, delivery_status, payment_method, created_at) VALUES ('out', ?, ?, ?, 'completed', 'delivered', 'Cash', ?)");
                $tStmt->execute([$ref, $userId, $transTotal, $time]);
                $tid = $pdo->lastInsertId();

                // Insert Items
                $iStmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                foreach($items as $item) {
                     $iStmt->execute([$tid, $item['pid'], $item['qty'], $item['price'], $item['sub']]);
                }
                
                $currentSales += $transTotal;
                $transCount++;
            }
        }
        
        $dailyTotal = $dailyGoods + $dailyPhoto;

        // Insert Daily Log (Matches EXACTLY significantly)
        $histSql = "INSERT INTO daily_sales_log (user_id, date, total_sales, sales_goods, sales_photostat, salary_taken, notes) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $histStmt = $pdo->prepare($histSql);
        $histStmt->execute([$userId, $currDate, $dailyTotal, $dailyGoods, $dailyPhoto, 30.00, "Auto-generated Details"]);
        $histCount++;
    }
    $message .= "✅ Seeded $histCount days of detailed history ($transCount receipts).<br>";

    // ---------------------------------------------------------
    // 3. SEED SUPPLIERS & CREATE ACCOUNTS (Data Tally)
    // ---------------------------------------------------------
    $suppliers = [
        ['Mydin Wholesale', '03-12345678', 'sales@mydin.com.my'],
        ['Pustaka Rakyat', '03-87654321', 'orders@pustaka.com'],
        ['Pemborong Alat Tulis Jaya', '012-3456789', 'ali@alatulis.com']
    ];
    
    $suppIds = [];
    $creds = []; // Store for display

    foreach($suppliers as $s) {
        $name = $s[0];
        $phone = $s[1];
        $email = $s[2];

        // 1. Create/Update USER Account
        $cleanName = preg_replace('/[^a-zA-Z0-9]/', '', $name); 
        $username = strtolower(substr($cleanName, 0, 8)) . "_sup";
        $rawPass = "password123";
        $hashPass = password_hash($rawPass, PASSWORD_DEFAULT);

        // Check if user exists (by email to avoid dupe)
        $chkU = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chkU->execute([$email]);
        $uid = $chkU->fetchColumn();

        if ($uid) {
            // Update exist user
            $pdo->prepare("UPDATE users SET username = ?, password = ?, role = 'supplier', full_name = ? WHERE id = ?")
                ->execute([$username, $hashPass, $name, $uid]);
        } else {
            // Create new
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name, email) VALUES (?, ?, 'supplier', ?, ?)");
            $stmt->execute([$username, $hashPass, $name, $email]);
            $uid = $pdo->lastInsertId();
        }
        $creds[] = ['user' => $username, 'pass' => $rawPass, 'name' => $name];

        // 2. Create/Update SUPPLIER Record
        $chkS = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");
        $chkS->execute([$name]);
        $sid = $chkS->fetchColumn();

        if ($sid) {
            $pdo->prepare("UPDATE suppliers SET user_id = ?, phone = ?, email = ? WHERE id = ?")
                ->execute([$uid, $phone, $email, $sid]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO suppliers (name, phone, email, user_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $uid]);
            $sid = $pdo->lastInsertId();
        }
        $suppIds[] = $sid;
    }
    $message .= "✅ Synced " . count($suppIds) . " Suppliers with User Accounts.<br>";

    // ---------------------------------------------------------
    // 4. SEED PURCHASE ORDERS (Restocking)
    // ---------------------------------------------------------
    $poCount = 0;
    foreach ($period as $date) {
        // 20% chance of a PO on any given day
        if (rand(1, 10) > 8) {
            $sid = $suppIds[array_rand($suppIds)];
            $ref = "PO-" . $date->format('Ymd') . "-" . rand(100, 999);
            
            // Random items
            $poTotal = 0;
            $poItems = [];
            $numItems = rand(3, 8);
            
            for($k=0; $k<$numItems; $k++) {
                // Get ANY product
                $p = $pdo->query("SELECT id, price_cost FROM products ORDER BY RAND() LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                $qty = rand(10, 50);
                $cost = $p['price_cost'] > 0 ? $p['price_cost'] : 0.50;
                $sub = $qty * $cost;
                $poItems[] = ['pid' => $p['id'], 'qty' => $qty, 'cost' => $cost, 'sub' => $sub];
                $poTotal += $sub;
            }

            // Status distribution (older = completed, recent = pending)
            $daysAgo = (new DateTime())->diff($date)->days;
            $status = ($daysAgo > 5) ? 'completed' : 'pending';
            $delStatus = ($daysAgo > 5) ? 'delivered' : 'pending';
            if ($daysAgo < 2) {
                $status = 'processing';
                $delStatus = 'shipped';
            }

            $tStmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, total_amount, status, delivery_status, created_at) VALUES ('in', ?, ?, ?, ?, ?, ?, ?)");
            $tStmt->execute([$ref, $userId, $sid, $poTotal, $status, $delStatus, $date->format('Y-m-d 09:00:00')]);
            $tid = $pdo->lastInsertId();

            $iStmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach($poItems as $item) {
                $iStmt->execute([$tid, $item['pid'], $item['qty'], $item['cost'], $item['sub']]);
            }
            $poCount++;
        }
    }
    $message .= "✅ Seeded $poCount Purchase Orders (Stock In).<br>";

    // ---------------------------------------------------------
    // 5. SEED RETURNS (Stock Out to Supplier)
    // ---------------------------------------------------------
    $retCount = 0;
    foreach ($period as $date) {
        // 5% chance of a Return
        if (rand(1, 100) > 95) {
            $sid = $suppIds[array_rand($suppIds)];
            $ref = "RET-" . $date->format('Ymd') . "-" . rand(10, 99);
            
            $p = $pdo->query("SELECT id, price_cost FROM products ORDER BY RAND() LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $qty = rand(1, 5);
            $cost = $p['price_cost'];
            $total = $qty * $cost;
            $status = 'completed';

            $tStmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, total_amount, status, created_at) VALUES ('return_out', ?, ?, ?, ?, ?, ?)");
            $tStmt->execute([$ref, $userId, $sid, $total, $status, $date->format('Y-m-d 14:00:00')]);
            $tid = $pdo->lastInsertId();

            $iStmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $iStmt->execute([$tid, $p['id'], $qty, $cost, $total]);
            $retCount++;
        }
    }
    $message .= "✅ Seeded $retCount Returns to Supplier.<br>";

    // 6. SEED TODAY (Transactions)
    // ---------------------------------------------------------
    $goodsProds = $pdo->query("SELECT id, name, price_sale FROM products WHERE price_sale < 15 ORDER BY RAND() LIMIT 5")->fetchAll();
    if ($goodsProds) {
        // Create 2-3 transactions
        for ($i=0; $i<3; $i++) {
            $ref = "POS-" . time() . "-G$i";
            $p = $goodsProds[array_rand($goodsProds)];
            $qty = rand(1, 3);
            $sub = $qty * $p['price_sale'];
            
            // Trans
            $tStmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, total_amount, status, delivery_status, payment_method, created_at) VALUES ('out', ?, ?, ?, 'completed', 'delivered', 'Cash', NOW())");
            $tStmt->execute([$ref, $userId, $sub]);
            $tid = $pdo->lastInsertId();
            
            // Item
            $iStmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $iStmt->execute([$tid, $p['id'], $qty, $p['price_sale'], $sub]);
            $transCount++;
        }
    }

    // B. Photostat (Use Service Product)
    $servProd = $pdo->query("SELECT p.id, p.price_sale FROM products p JOIN categories c ON p.category_id = c.id WHERE c.name LIKE '%Service%' OR c.name LIKE '%Foto%' LIMIT 1")->fetch();
    if ($servProd) {
        // FORCE MINIMUM RM30
        $target = rand(30, 80);
        $price = $servProd['price_sale'] > 0 ? $servProd['price_sale'] : 0.10;
        $qty = ceil($target / $price);
        $finalTotal = $qty * $price;

        $ref = "POS-" . time() . "-PHOTO";
        $tStmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, total_amount, status, delivery_status, payment_method, created_at) VALUES ('out', ?, ?, ?, 'completed', 'delivered', 'Cash', NOW())");
        $tStmt->execute([$ref, $userId, $finalTotal]);
        $tid = $pdo->lastInsertId();

        $iStmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
        $iStmt->execute([$tid, $servProd['id'], $qty, $price, $finalTotal]);
        $transCount++;
        $message .= "✅ Seeded Photostat Sales: RM $finalTotal ($qty pages).<br>";
    }
    $message .= "✅ Seeded $retCount Returns to Supplier.<br>";

    // ---------------------------------------------------------
    // 5.5 SEED ACTIVE "PENDING" ORDERS (Action Required)
    // ---------------------------------------------------------
    // Force 1 "Out for Delivery" (Ready to Verify)
    $sid = $suppIds[array_rand($suppIds)];
    $ref = "PO-ACTIVE-" . rand(1000, 9999);
    $tStmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, total_amount, status, delivery_status, created_at) VALUES ('in', ?, ?, ?, 150.00, 'out_for_delivery', 'out_for_delivery', NOW())");
    $tStmt->execute([$ref, $userId, $sid]);
    $tid = $pdo->lastInsertId();
    // Add item
    $p = $pdo->query("SELECT id FROM products LIMIT 1")->fetch();
    $pdo->prepare("INSERT INTO transaction_items VALUES (NULL, ?, ?, 10, 15.00, 150.00)")->execute([$tid, $p['id']]);
    $message .= "✅ Seeded 1 Active PO (Out for Delivery).<br>";

    // Force 1 "Shipped" (On the way)
    $sid = $suppIds[array_rand($suppIds)];
    $ref = "PO-SHIP-" . rand(1000, 9999);
    $tStmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, total_amount, status, delivery_status, created_at) VALUES ('in', ?, ?, ?, 200.00, 'shipped', 'shipped', NOW())");
    $tStmt->execute([$ref, $userId, $sid]);
    $tid = $pdo->lastInsertId();
    // Add item
    $pdo->prepare("INSERT INTO transaction_items VALUES (NULL, ?, ?, 20, 10.00, 200.00)")->execute([$tid, $p['id']]);
    $message .= "✅ Seeded 1 Active PO (Shipped).<br>";

    // 6. SEED TODAY (Transactions)

} catch (Exception $e) {
    $message .= "❌ ERROR: " . $e->getMessage() . "<br>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Data Result</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">System Data Repair Tool</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <?php echo $message; ?>
                </div>
                
                <h5 class="mt-4">Login Credentials (Suppliers):</h5>
                <table class="table table-bordered table-sm">
                    <thead><tr><th>Supplier</th><th>Username</th><th>Password</th></tr></thead>
                    <tbody>
                        <?php foreach($creds as $c): ?>
                        <tr>
                            <td><?php echo $c['name']; ?></td>
                            <td class="fw-bold"><?php echo $c['user']; ?></td>
                            <td><?php echo $c['pass']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <h5 class="mt-4">Verify This Data:</h5>
                <ul>
                    <li>History: Cleared and re-populated.</li>
                    <li>Today's Sales: Should include Photostat > RM30.</li>
                </ul>

                <hr>
                <div class="d-grid">
                    <a href="/ecoop-inventory/daily_closing/index.php" class="btn btn-success btn-lg">
                        <i class="fas fa-check"></i> Open Daily Closing Report Now
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
