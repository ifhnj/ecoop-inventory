<?php
// seed_more_suppliers.php
require_once 'config/database.php';

echo "<h2>🏭 Adding More Real-World Suppliers...</h2>";

$new_suppliers = [
    [
        'name' => 'Pustaka Rakyat (M) Sdn Bhd',
        'contact_person' => 'Mr. Tan',
        'phone' => '03-3344 1234',
        'email' => 'sales@pustakarakyat.com',
        'address' => 'Lot 12, Jalan Meru, Klang, Selangor'
    ],
    [
        'name' => 'F&N Beverages Marketing',
        'contact_person' => 'En. Razak',
        'phone' => '03-9235 2345',
        'email' => 'orders@fnbm.com.my',
        'address' => 'Shah Alam Industrial Park'
    ],
    [
        'name' => 'Gardenia Bakeries KL',
        'contact_person' => 'Driver Mat',
        'phone' => '03-5542 3212',
        'email' => 'support@gardenia.com.my',
        'address' => 'Lot 3, Persiaran Jubli Perak, Shah Alam'
    ],
    [
        'name' => 'Syarikat Buku & Alat Tulis Cemerlang',
        'contact_person' => 'Pn. Hajah Siti',
        'phone' => '012-345 6789',
        'email' => 'cemerlang_stationery@gmail.com',
        'address' => 'No 45, Jalan Tuanku, Kuala Lumpur'
    ],
    [
        'name' => 'Koperasi Nasional (Uniforms)',
        'contact_person' => 'Cik Suzi',
        'phone' => '03-2222 8888',
        'email' => 'sales@koperasi.coop',
        'address' => 'Wisma Ungku Aziz, Petaling Jaya'
    ],
    [
        'name' => 'Pembekal Roti & Kuih Muih Mak Jah',
        'contact_person' => 'Mak Jah',
        'phone' => '019-998 8776',
        'email' => '-',
        'address' => 'Kampung Baru, KL'
    ]
];

try {
    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM suppliers WHERE name = ?");
    $stmt_insert = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");

    $added = 0;
    foreach ($new_suppliers as $s) {
        $stmt_check->execute([$s['name']]);
        if ($stmt_check->fetchColumn() == 0) {
            $stmt_insert->execute([$s['name'], $s['contact_person'], $s['phone'], $s['email'], $s['address']]);
            echo "✅ Added: {$s['name']} ({$s['contact_person']})<br>";
            $added++;
        } else {
            echo "ℹ️ Exists: {$s['name']}<br>";
        }
    }

    echo "<h3>🎉 Done! Added $added new suppliers.</h3>";
    echo "<br><a href='transactions/stock_in.php'>Try Create Order Now</a>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
