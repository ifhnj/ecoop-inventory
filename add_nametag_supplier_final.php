<?php
require_once 'config/database.php';

echo "<h2>📛 Adding Nametag Supplier (Force Fix)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Define Suppliers to Add
    $suppliers = [
        [
            'name' => 'Pembekal Tanda Nama Setia',
            'contact' => 'Admin Setia',
            'phone' => '012-111 2222',
            'email' => 'setia@nametag.com',
            'username' => 'sup_nametag',
            'password' => 'password123' 
        ],
        [
            'name' => 'Desa Mineral Water Sdn Bhd',
            'contact' => 'En. Zamri',
            'phone' => '019-888 7777',
            'email' => 'sales@desawater.com.my',
            'username' => 'sup_desa',
            'password' => 'password123'
        ],
        [
            'name' => 'Kluang Stationers Sdn Bhd',
            'contact' => 'Pn. Zetty', 
            'phone' => '07-7723456', 
            'email' => 'kluang@stationery.com',
            'username' => 'supplier_kluang', 
            'password' => 'password123'
        ]
    ];

    foreach ($suppliers as $s) {
        $name = $s['name'];
        $username = $s['username'];
        $email = $s['email'];
        
        // A. Ensure User Account Exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $uid = $stmt->fetchColumn();

        if (!$uid) {
            $hashed = password_hash($s['password'], PASSWORD_DEFAULT);
            $stmt_ins = $pdo->prepare("INSERT INTO users (full_name, username, password, email, role, status) VALUES (?, ?, ?, ?, 'supplier', 'active')");
            $stmt_ins->execute([$name, $username, $hashed, $email]);
            $uid = $pdo->lastInsertId();
            echo "✅ Created User: $username ($name)<br>";
        } else {
            echo "ℹ️ User Exists: $username<br>";
        }

        // B. Ensure Supplier Profile Exists
        $stmt_s = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");
        $stmt_s->execute([$name]);
        $sid = $stmt_s->fetchColumn();

        if (!$sid) {
            $stmt_ins_s = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email) VALUES (?, ?, ?, ?)");
            $stmt_ins_s->execute([$name, $s['contact'], $s['phone'], $email]);
            echo "✅ Created Supplier Profile: $name<br>";
        } else {
            echo "ℹ️ Supplier Profile Exists: $name<br>";
        }
    }

    $pdo->commit();
    echo "<h3>🎉 Fix Complete! Supplier list should now be populated.</h3>";
    echo "<a href='admin/notify_supplier.php?context=nametag'>Check Nametag Suppliers</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
