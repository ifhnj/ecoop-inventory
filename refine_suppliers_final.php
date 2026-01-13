<?php
// refine_suppliers_final.php
require_once 'config/database.php';

echo "<h2>💎 Refining Suppliers (Inventory-Based & Legit)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. DELETE ALL SUPPLIERS (To remove duplicates/irrelevant ones completely)
    // We need to handle FK constraints. We will set product supplier_ids to NULL first.
    $pdo->exec("UPDATE products SET supplier_id = NULL");
    $pdo->exec("DELETE FROM suppliers");
    $pdo->exec("ALTER TABLE suppliers AUTO_INCREMENT = 1"); // Reset IDs if possible

    echo "<li>Wiped old supplier data for a fresh start.</li>";

    // 2. DEFINE LEGIT SUPPLIERS (Based on typical School Coop Categories)
    $suppliers = [
        'stationery' => [
            'name' => 'Pustaka Rakyat (M) Sdn Bhd',
            'contact' => 'Mr. Tan',
            'phone' => '03-3344 1234',
            'email' => 'sales@pustakarakyat.com',
            'desc' => 'General Stationery & Books'
        ],
        'books' => [
            'name' => 'Penerbitan Pelangi Sdn Bhd',
            'contact' => 'Cik Sarah',
            'phone' => '03-8989 5555',
            'email' => 'orders@pelangibooks.com',
            'desc' => 'Workbooks & Reference Books'
        ],
        'uniform' => [
            'name' => 'Cangih Apparels (Uniforms)',
            'contact' => 'En. Ramli',
            'phone' => '03-5566 7788',
            'email' => 'sales@cangih.com',
            'desc' => 'School Uniforms & Sports Attire'
        ],
        'office' => [
            'name' => 'Syarikat Alat Tulis Cemerlang',
            'contact' => 'Pn. Hajah Siti',
            'phone' => '012-345 6789',
            'email' => 'cemerlang_stationery@gmail.com',
            'desc' => 'Files, Paper, Office Supplies'
        ]
    ];

    $sup_ids = [];
    $stmt_ins = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email) VALUES (?, ?, ?, ?)");

    foreach ($suppliers as $key => $s) {
        $stmt_ins->execute([$s['name'], $s['contact'], $s['phone'], $s['email']]);
        $sup_ids[$key] = $pdo->lastInsertId();
        echo "<li>Created Supplier: <strong>{$s['name']}</strong></li>";
    }

    // 3. INTELLIGENTLY LINK PRODUCTS
    $products = $pdo->query("SELECT id, name, sku FROM products")->fetchAll();
    $update_prod = $pdo->prepare("UPDATE products SET supplier_id = ? WHERE id = ?");
    
    $count = 0;
    foreach ($products as $p) {
        $name = strtolower($p['name']);
        $sid = null;

        if (strpos($name, 'buku') !== false || strpos($name, 'book') !== false || strpos($name, 'kamus') !== false) {
            $sid = $sup_ids['books'];
        } elseif (strpos($name, 'baju') !== false || strpos($name, 't-shirt') !== false || strpos($name, 'kain') !== false) {
            $sid = $sup_ids['uniform'];
        } elseif (strpos($name, 'fail') !== false || strpos($name, 'kertas') !== false || strpos($name, 'a4') !== false) {
            $sid = $sup_ids['office'];
        } else {
            // Default to Pustaka Rakyat (General Stationery)
            $sid = $sup_ids['stationery'];
        }

        if ($sid) {
            $update_prod->execute([$sid, $p['id']]);
            $count++;
        }
    }

    echo "<li>Linked $count products to the most relevant supplier.</li>";

    $pdo->commit();
    echo "<h3>✅ Suppliers are now Legit & Clean!</h3>";
    echo "<p>No more duplicate names or irrelevant 'Bakery' suppliers.</p>";
    echo "<br><a href='transactions/stock_in.php'>View New Supplier List</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
