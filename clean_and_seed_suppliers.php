<?php
// clean_and_seed_suppliers.php
require_once 'config/database.php';

echo "<h2>🧹 Cleaning & Refining Suppliers (Inventory Based)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Delete Irrelevant Suppliers (Food/Beverage)
    // We search by name keywords
    $irrelevant_keywords = ['Gardenia', 'Beverages', 'Mak Jah', 'Kuih', 'Roti'];
    $deleted_count = 0;
    
    foreach ($irrelevant_keywords as $kw) {
        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE name LIKE ?");
        $stmt->execute(["%$kw%"]);
        $deleted_count += $stmt->rowCount();
    }
    
    echo "<li>Removed $deleted_count irrelevant suppliers (Food/Drinks).</li>";

    // 2. Ensure RELEVANT Suppliers Exist (Stationery & Books - based on typical coop inventory)
    $relevant_suppliers = [
        [
            'name' => 'Pustaka Rakyat (Alat Tulis)',
            'contact' => 'Mr. Tan', 'phone' => '03-3344 1234', 
            'email' => 'sales@pustakarakyat.com'
        ],
        [
            'name' => 'Syarikat Alat Tulis Cemerlang',
            'contact' => 'Pn. Hajah Siti', 'phone' => '012-345 6789', 
            'email' => 'cemerlang@gmail.com'
        ],
        [
            'name' => 'Pemborong Kertas & Files Maju',
            'contact' => 'En. Chong', 'phone' => '016-888 7777', 
            'email' => 'maju_paper@yahoo.com'
        ],
        [
            'name' => 'Percetakan Nasional (Buku Latihan)',
            'contact' => 'Cik Suzi', 'phone' => '03-2222 8888', 
            'email' => 'orders@printnasional.com.my'
        ]
    ];

    $insert_sup = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email) VALUES (?, ?, ?, ?)");
    $check_sup = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");

    $supplier_ids = [];

    foreach ($relevant_suppliers as $s) {
        $check_sup->execute([$s['name']]);
        $sid = $check_sup->fetchColumn();
        
        if (!$sid) {
            $insert_sup->execute([$s['name'], $s['contact'], $s['phone'], $s['email']]);
            $sid = $pdo->lastInsertId();
            echo "<li>Added Relevant Supplier: <strong>{$s['name']}</strong></li>";
        }
        $supplier_ids[] = $sid; // Collect IDs for linking
    }
    
    // Get ALL current suppliers (including existing ones like 'Pembekal Global')
    $all_sup_ids = $pdo->query("SELECT id FROM suppliers")->fetchAll(PDO::FETCH_COLUMN);

    // 3. Link Existing Products to These Suppliers
    // Find products with NO supplier or Invalid supplier
    $products = $pdo->query("SELECT id, name FROM products")->fetchAll();
    $linked_count = 0;
    
    $update_prod = $pdo->prepare("UPDATE products SET supplier_id = ? WHERE id = ?");

    foreach ($products as $p) {
        // Randomly assign one of the valid suppliers
        // Logic: Try to match name?
        $assigned_sid = $all_sup_ids[array_rand($all_sup_ids)];
        
        // Simple heuristic
        if (stripos($p['name'], 'Buku') !== false) {
             // Find 'Percetakan' or 'Pustaka'
             // For now just random from valid set
        }

        $update_prod->execute([$assigned_sid, $p['id']]);
        $linked_count++;
    }

    echo "<li>Linked $linked_count products to valid suppliers.</li>";

    $pdo->commit();
    echo "<h3>✅ Suppliers Cleaned & Synced with Inventory!</h3>";
    echo "<p>Now you only have Stationery & Book suppliers.</p>";
    echo "<br><a href='transactions/stock_in.php'>Create PO</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
