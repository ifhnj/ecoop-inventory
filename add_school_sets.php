<?php
// add_school_sets.php
require_once 'config/database.php';

echo "<h2>🎒 Adding School Sets (Pakej Persekolahan)...</h2>";

try {
    $pdo->beginTransaction();

    // 1. Create Category
    $cat_name = 'Set Persekolahan (School Sets)';
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$cat_name]);
    $cat = $stmt->fetch();
    
    if (!$cat) {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$cat_name]);
        $cat_id = $pdo->lastInsertId();
    } else {
        $cat_id = $cat['id'];
    }
    
    // Safety Cleanup: Remove old/generic F4/F5 sets if re-running
    $pdo->exec("DELETE FROM products WHERE category_id = $cat_id AND (name LIKE '%Aliran Sains%' OR name LIKE '%Aliran Prinsip%' OR name LIKE '%Aliran Seni%')");

    // LIST TO INSERT
    $items = [];

    // --- LOGIC HELPERS ---
    // Base Rates
    $fee_wifi = 50.00; // One-time
    $fee_misc = 30.00; // One-time
    $base_items = 120.00; // Uniform, Basic Books etc.
    
    $existing_student_discount = $fee_wifi + $fee_misc; // They don't pay one-time fees
    
    // --- FORM 1 - 3 (Lower Forms) ---
    // Criteria: Muslim/Non, Muzik/Seni
    $levels = ['Ting. 1', 'Ting. 2', 'Ting. 3'];
    $religions = ['Muslim', 'Non-Muslim'];
    $streams_lower = ['Muzik', 'Seni'];

    foreach ($levels as $lvl) {
        foreach ($religions as $rel) {
            foreach ($streams_lower as $str) {
                // NEW STUDENT
                $sku_new = "SET-" . str_replace(['Ting. ', ' '], '', $lvl) . "-NEW-" . substr($rel,0,3) . "-" . strtoupper($str);
                $name_new = "Set $lvl (Baru) - $rel - $str";
                $price_new = $base_items + $fee_wifi + $fee_misc;
                
                // Adjustments
                if ($str == 'Muzik') $price_new += 15.00; // Music books expensive
                if ($rel == 'Muslim') $price_new += 10.00; // Agama books
                
                $items[] = [$name_new, $sku_new, $price_new];

                // EXISTING STUDENT
                $sku_old = "SET-" . str_replace(['Ting. ', ' '], '', $lvl) . "-OLD-" . substr($rel,0,3) . "-" . strtoupper($str);
                $name_old = "Set $lvl (Lama) - $rel - $str";
                $price_old = $price_new - $existing_student_discount - 20.00; 

                $items[] = [$name_old, $sku_old, $price_old];
            }
        }
    }

    // --- FORM 4 - 5 (Upper Forms) - BY CLASS ---
    // User Classes: STA, STB, STC1, STC2, K1, K2, K3
    // Class Pricing Logic (Assumption): 
    // STA/STB (Science) = Most Expensive (+40)
    // STC (Technical) = Medium (+30)
    // K (Kemanusiaan) = Standard (+20)
    
    $levels_upper = ['Ting. 4', 'Ting. 5'];
    
    $classes = [
        'STA' => 45.00, 
        'STB' => 45.00,
        'STC1' => 35.00,
        'STC2' => 35.00,
        'K1' => 25.00,
        'K2' => 25.00,
        'K3' => 20.00
    ];

    foreach ($levels_upper as $lvl) {
        foreach ($classes as $cls_name => $cls_cost) {
             // NEW STUDENT (F4 mostly)
             $sku_new = "SET-" . str_replace(['Ting. ', ' '], '', $lvl) . "-NEW-" . $cls_name;
             $name_new = "Set $lvl (Baru) - Kelas $cls_name";
             $price_new = $base_items + $fee_wifi + $fee_misc + $cls_cost;
             
             $items[] = [$name_new, $sku_new, $price_new];

             // EXISTING STUDENT (F5 mostly)
             $sku_old = "SET-" . str_replace(['Ting. ', ' '], '', $lvl) . "-OLD-" . $cls_name;
             $name_old = "Set $lvl (Lama) - Kelas $cls_name";
             $price_old = $price_new - $existing_student_discount; // Deduct one-time fees
             
             $items[] = [$name_old, $sku_old, $price_old];
        }
    }

    // EXECUTION
    $count = 0;
    foreach ($items as $item) {
        $name = $item[0];
        $sku = $item[1];
        $price = round($item[2], 2); // Round to 2 decimals
        $cost = round($price * 0.75, 2); // 25% margin
        
        // Check exist
        $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $check->execute([$sku]);
        
        if (!$check->fetch()) {
             $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, 50, 1)");
             $stmt->execute([$name, $sku, $cat_id, $cost, $price]);
             $count++;
        }
    }

    $pdo->commit();
    echo "<h3>✅ Generated $count School Bundles/Sets!</h3>";
    echo "<p>Included Classes: STA, STB, STC1, STC2, K1, K2, K3</p>";
    echo "<div style='max-height: 400px; overflow-y:auto; border:1px solid #ccc; padding:10px;'>";
    echo "<table border='1' width='100%'><tr><th>SKU</th><th>Name</th><th>Price</th></tr>";
    foreach ($items as $i) {
        echo "<tr><td>{$i[1]}</td><td>{$i[0]}</td><td>RM ".number_format($i[2],2)."</td></tr>";
    }
    echo "</table></div>";
    echo "<br><a href='transactions/stock_out.php'>Go to POS</a>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
