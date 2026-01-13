<?php
// force_add_desa_web.php
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fixing Supplier Data...</title>
    <style>
        body { font-family: sans-serif; text-align: center; padding: 50px; background: #f3f4f6; }
        .card { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
        h1 { color: #0B6623; }
        .log { text-align: left; background: #eee; padding: 10px; border-radius: 5px; font-family: monospace; }
        .btn { display: inline-block; padding: 10px 20px; background: #0B6623; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>🛠️ Updating System...</h1>
        <div class="log">
<?php
try {
    // 1. Create 'Drinks' Category if missing
    $cat_name = 'Minuman / Drinks';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat_id = $stmt->fetchColumn();

    if (!$cat_id) {
        $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, 'Mineral water, soft drinks, etc.')")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
        echo "<div>✅ Created Category: $cat_name</div>";
    } else {
        echo "<div>ℹ️ Category Exists: $cat_name</div>";
    }

    // 2. Add Supplier 'Desa Mineral'
    $sup_name = 'Desa Mineral Water Sdn Bhd';
    $stmt = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");
    $stmt->execute([$sup_name]);
    $sup_id = $stmt->fetchColumn();

    if (!$sup_id) {
        $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, 'En. Zamri', '019-888 7777', 'sales@desawater.com.my', 'Kawasan Perindustrian Desa, KL')")->execute([$sup_name]);
        $sup_id = $pdo->lastInsertId();
        echo "<div>✅ Created Supplier: $sup_name</div>";
    } else {
        echo "<div>ℹ️ Supplier Exists: $sup_name</div>";
    }

    // 3. Add/Link Product
    $prod_name = 'Air Mineral Desa (500ml)';
    $stmt = $pdo->prepare("SELECT id FROM products WHERE name LIKE ?");
    $stmt->execute(['%Air Mineral%']);
    $prod_id = $stmt->fetchColumn();

    if ($prod_id) {
        // Link existing
        $pdo->prepare("UPDATE products SET supplier_id = ?, category_id = ? WHERE id = ?")->execute([$sup_id, $cat_id, $prod_id]);
        echo "<div>✅ Linked existing product (ID: $prod_id) to Desa Mineral.</div>";
    } else {
        // Create new
        $pdo->prepare("INSERT INTO products (name, sku, category_id, supplier_id, price_cost, price_sale, stock_quantity) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$prod_name, 'DRINK-DESA-500', $cat_id, $sup_id, 0.80, 1.50, 48]);
        echo "<div>✅ Created New Product: $prod_name</div>";
    }

} catch (Exception $e) {
    echo "<div style='color:red'>❌ Error: " . $e->getMessage() . "</div>";
}
?>
        </div>
        <a href="transactions/stock_in.php" class="btn">Selesai! Buka Purchase Order</a>
    </div>
</body>
</html>
