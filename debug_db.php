<?php
// debug_db.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<h1>Database Diagnostic</h1>";

try {
    // 1. Check Users
    echo "<h2>Users (role='supplier')</h2>";
    $stm = $pdo->query("SELECT id, username, full_name, role FROM users WHERE role='supplier'");
    $users = $stm->fetchAll(PDO::FETCH_ASSOC);
    if (empty($users)) {
        echo "<p style='color:red;'>NO SUPPLIERS FOUND IN 'users' TABLE.</p>";
    } else {
        echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Name</th></tr>";
        foreach($users as $u) {
            echo "<tr><td>{$u['id']}</td><td>{$u['username']}</td><td>{$u['full_name']}</td></tr>";
        }
        echo "</table>";
    }

    // 2. Check Suppliers Table
    echo "<h2>Suppliers Directory (suppliers table)</h2>";
    $stm = $pdo->query("SELECT * FROM suppliers");
    $supps = $stm->fetchAll(PDO::FETCH_ASSOC);
    if (empty($supps)) {
        echo "<p style='color:red;'>NO SUPPLIERS FOUND IN 'suppliers' TABLE.</p>";
    } else {
        echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Email</th></tr>";
        foreach($supps as $s) {
            echo "<tr><td>{$s['id']}</td><td>{$s['name']}</td><td>{$s['email']}</td></tr>";
        }
        echo "</table>";
    }

    // 3. Transactions
    echo "<h2>Transactions</h2>";
    $count = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
    echo "<p>Total Transactions: $count</p>";

    // 4. Nametags
    echo "<h2>Nametag Orders</h2>";
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM nametag_orders")->fetchColumn();
        echo "<p>Total Nametags: $count</p>";
    } catch(Exception $e) { echo "Table missing."; }

} catch (Exception $e) {
    echo "<h3 style='color:red'>Database Error: " . $e->getMessage() . "</h3>";
}
?>
