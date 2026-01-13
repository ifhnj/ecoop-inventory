<?php
// force_add_desa.php
require_once 'config/database.php';

$log = [];

try {
    // 1. Create 'Drinks' Category if missing
    $cat_name = 'Minuman / Drinks';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat_id = $stmt->fetchColumn();

    if (!$cat_id) {
        $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, 'Mineral water, soft drinks, etc.')")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
        $log[] = "Created Category: $cat_name";
    }

    // 2. Add Supplier 'Desa Mineral'
    $sup_name = 'Desa Mineral Water Sdn Bhd';
    $stmt = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");
    $stmt->execute([$sup_name]);
    $sup_id = $stmt->fetchColumn();

    if (!$sup_id) {
        $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, 'En. Zamri', '019-888 7777', 'sales@desawater.com.my', 'Kawasan Perindustrian Desa, KL')")->execute([$sup_name]);
        $sup_id = $pdo->lastInsertId();
        $log[] = "Created Supplier: $sup_name";
    } else {
        $log[] = "Supplier Exists: $sup_name (ID: $sup_id)";
    }

    // 3. Add/Link Product
    $prod_name = 'Air Mineral Desa (500ml)';
    $stmt = $pdo->prepare("SELECT id FROM products WHERE name LIKE ?");
    $stmt->execute(['%Air Mineral Desa%']);
    $prod_id = $stmt->fetchColumn();

    if ($prod_id) {
        // Link existing product to this supplier
        $pdo->prepare("UPDATE products SET supplier_id = ?, category_id = ? WHERE id = ?")->execute([$sup_id, $cat_id, $prod_id]);
        $log[] = "Updated existing product (ID: $prod_id) to link to Desa Mineral.";
    } else {
        // Create new Product
        $pdo->prepare("INSERT INTO products (name, sku, category_id, supplier_id, price_cost, price_sale, stock_quantity) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$prod_name, 'DRINK-DESA-500', $cat_id, $sup_id, 0.80, 1.50, 48]);
        $log[] = "Created New Product: $prod_name";
    }

} catch (Exception $e) {
    $log[] = "Error: " . $e->getMessage();
}

file_put_contents('debug_output.txt', implode("\n", $log));
?>
