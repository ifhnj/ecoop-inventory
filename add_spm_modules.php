<?php
// add_spm_modules.php
require_once 'config/database.php';

echo "<h2>🎓 Adding SPM Modules & Technique Books...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Get Category 'Buku Aktiviti'
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Buku Aktiviti%' LIMIT 1");
    $stmt->execute();
    $cat = $stmt->fetch();
    
    if (!$cat) {
        // Fallback: Check 'Buku Latihan' or create
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Buku Latihan%' LIMIT 1");
        $stmt->execute();
        $cat = $stmt->fetch();
        if (!$cat) {
             die("Category 'Buku Aktiviti' not found.");
        }
    }
    $cat_id = $cat['id'];

    // 2. Define SPM Modules
    // [Name, SKU_Suffix, Price]
    $modules = [
        ['Modul Score A+ Bahasa Melayu SPM', 'MOD-BM-SPM', 15.90],
        ['Modul Score A+ English SPM', 'MOD-BI-SPM', 15.90],
        ['Modul Score A+ Sejarah SPM', 'MOD-SEJ-SPM', 14.90],
        ['Modul Score A+ Matematik SPM', 'MOD-MAT-SPM', 16.90],
        
        ['Teknik Menjawab SPM Biologi (Kertas 2)', 'TEK-BIO-SPM', 18.00],
        ['Teknik Menjawab SPM Fizik (Kertas 2)', 'TEK-PHY-SPM', 18.00],
        ['Teknik Menjawab SPM Kimia (Kertas 2)', 'TEK-CHEM-SPM', 18.00],
        ['Teknik Menjawab SPM Matematik Tambahan', 'TEK-ADDM-SPM', 19.50],
        
        ['Modul Gemilang Perniagaan SPM', 'MOD-NIAGA-SPM', 17.50],
        ['Modul Gemilang Prinsip Akaun SPM', 'MOD-ACC-SPM', 18.50],
        ['Modul KBAT Sains SPM', 'MOD-SCI-KBAT', 15.00],
        
        ['Koleksi Soalan Percubaan SPM (Semua Subjek)', 'KOL-TRIAL-SPM', 22.00]
    ];

    $count = 0;
    foreach ($modules as $m) {
        $name = $m[0];
        $sku = $m[1];
        $price = $m[2];
        $cost = $price * 0.75;

        // Check duplicate
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);

        if (!$check->fetch()) {
            // Supplier: Randomize or Pustaka
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id, type) VALUES (?, ?, ?, ?, ?, ?, 1, 'single')");
            $stmt->execute([$name, $sku, $cat_id, $cost, $price, rand(20, 50)]);
            $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Added $count SPM Modules and Technique Books!</h3>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
