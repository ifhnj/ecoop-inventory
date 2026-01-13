<?php
// seed_specific_suppliers.php
require_once 'config/database.php';

try {
    echo "<h1>Creating Specific Supplier Accounts</h1>";
    $pdo->beginTransaction();

    $suppliers_to_create = [
        [
            'name' => 'Pustaka Rakyat (M) Sdn Bhd',
            'contact' => 'Manager', 'phone' => '03-1234 5678', 'email' => 'pustaka@example.com'
        ],
        [
            'name' => 'Penerbitan Pelangi Sdn Bhd',
            'contact' => 'Sales Dept', 'phone' => '03-8765 4321', 'email' => 'pelangi@example.com'
        ],
        [
            'name' => 'Cangih Apparels (Uniforms)',
            'contact' => 'En. Ahmad', 'phone' => '012-345 6789', 'email' => 'cangih@example.com'
        ],
        [
            'name' => 'Syarikat Alat Tulis Cemerlang',
            'contact' => 'Pn. Siti', 'phone' => '019-888 7777', 'email' => 'cemerlang@example.com'
        ],
        [
            'name' => 'Desa Mineral Water Sdn Bhd',
            'contact' => 'Support', 'phone' => '03-5555 1111', 'email' => 'desa@example.com'
        ],
        [
            'name' => 'Pembekal Tanda Nama Setia',
            'contact' => 'Admin', 'phone' => '017-222 3333', 'email' => 'setia@example.com'
        ],
        [
            'name' => 'Pembekal Tanda Nama Ali Enterprise',
            'contact' => 'Ali', 'phone' => '013-999 0000', 'email' => 'ali@example.com'
        ]
    ];

    $check_sup = $pdo->prepare("SELECT id FROM suppliers WHERE name = ?");
    $insert_sup = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email) VALUES (?, ?, ?, ?)");
    
    $check_user = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $insert_user = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, ?, 'supplier', 'active')");

    $results = [];

    foreach ($suppliers_to_create as $s) {
        $name = $s['name'];
        // 1. Ensure Supplier Exists
        $check_sup->execute([$name]);
        $sid = $check_sup->fetchColumn();

        if (!$sid) {
            $insert_sup->execute([$name, $s['contact'], $s['phone'], $s['email']]);
            $sid = $pdo->lastInsertId();
            $status_sup = "Created New Supplier";
        } else {
            $status_sup = "Supplier Already Exists";
        }

        // 2. Ensure User Account Exists
        // Generate a clean username
        $clean = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
        $username = "sup_" . substr($clean, 0, 10);
        $password = "Supplier123!"; // Strict requirement compliant
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        
        // Ensure username hasn't been taken by checking first
        $suffix = 1;
        $original_username = $username;
        while(true) {
             $check_user->execute([$username]);
             if($check_user->fetchColumn()) {
                 // But wait, is it the SAME supplier?
                 // Check if full_name matches
                 $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND full_name = ?");
                 $stmt->execute([$username, $name]);
                 if ($stmt->fetch()) {
                     $status_user = "User Already Exists";
                     break; // It's the same user, we are good
                 }
                 // Collision with different user
                 $username = $original_username . $suffix++;
             } else {
                 // Username free, create it
                 $insert_user->execute([$username, $hashed, $name, $s['email']]);
                 $status_user = "Created New User";
                 break;
             }
        }

        $results[] = [
            'Supplier' => $name,
            'Username' => $username,
            'Password' => $password,
            'Status' => "$status_sup | $status_user"
        ];
    }

    $pdo->commit();
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr><th>Supplier Name</th><th>Username</th><th>Password</th><th>Status</th></tr>";
    foreach ($results as $r) {
        echo "<tr>";
        echo "<td>{$r['Supplier']}</td>";
        echo "<td>{$r['Username']}</td>";
        echo "<td>{$r['Password']}</td>";
        echo "<td>{$r['Status']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Write to file for checking
    $log = "SUPPLIER CREDENTIALS:\n";
    foreach($results as $r) {
        $log .= "{$r['Supplier']} | User: {$r['Username']} | Pass: {$r['Password']}\n";
    }
    file_put_contents('supplier_creds_generated.txt', $log);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
