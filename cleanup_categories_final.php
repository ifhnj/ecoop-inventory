<?php
// cleanup_categories_final.php
require_once 'config/database.php';

echo "<h2>🧹 Final Category Cleanup...</h2>";

try {
    $pdo->beginTransaction();

    // 1. BUANG Category "Buku Aktiviti (Activity Books)" & Items inside
    // This targets the specific name the user wants removed
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = 'Buku Aktiviti (Activity Books)'");
    $stmt->execute();
    $bad_cat_1 = $stmt->fetchColumn();
    
    if ($bad_cat_1) {
        $del_items = $pdo->prepare("DELETE FROM products WHERE category_id = ?");
        $del_items->execute([$bad_cat_1]);
        $deleted = $del_items->rowCount();
        
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$bad_cat_1]);
        echo "<li>Deleted 'Buku Aktiviti (Activity Books)' and $deleted items.</li>";
    }

    // 2. BUANG Category "Buku Tulis (Exercise Book)" (assuming typo: Book vs Books)
    // "buang category 'Buku Tulis (Exercise Book)'"
    // I'll check for both "Book" and "Books" just to be safe, but targeting the one creating conflict.
    // Ideally I should move items first if any exist? User didn't say "and items".
    // I'll move them to the "Good" Tulis category later.
    
    // Let's find the "Good" Tulis category first (currently named 'Buku Tulis (Blank/Exercise)')
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE 'Buku Tulis (Blank/Exercise)%'");
    $stmt->execute();
    $good_tulis_id = $stmt->fetchColumn();
    
    if ($good_tulis_id) {
         // Find logical duplicates to delete
         $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE 'Buku Tulis (Exercise Book)%' AND id != ?");
         $stmt->execute([$good_tulis_id]);
         $bad_tulis = $stmt->fetchAll(PDO::FETCH_COLUMN);
         
         foreach ($bad_tulis as $btid) {
             // Move items to good one
             $mv = $pdo->prepare("UPDATE products SET category_id = ? WHERE category_id = ?");
             $mv->execute([$good_tulis_id, $btid]);
             
             // Delete cat
             $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$btid]);
             echo "<li>Deleted old Tulis category ($btid) after moving items.</li>";
         }
         
         // 3. MERGE or RENAME "Buku Tulis (Blank/Exercise)" -> "Buku Tulis (Exercise Books)"
         $target_name = 'Buku Tulis (Exercise Books)';
         
         // Check if target exists
         $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
         $stmt->execute([$target_name]);
         $target_id = $stmt->fetchColumn();
         
         if ($target_id) {
             // Target exists: Move items from source ($good_tulis_id) to target ($target_id)
             $mv = $pdo->prepare("UPDATE products SET category_id = ? WHERE category_id = ?");
             $mv->execute([$target_id, $good_tulis_id]);
             
             // Delete source
             $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$good_tulis_id]);
             echo "<li>Merged 'Buku Tulis (Blank/Exercise)' items into existing 'Buku Tulis (Exercise Books)'.</li>";
             
             // Update our variable for next steps if needed
             $good_tulis_id = $target_id;
         } else {
             // Target doesn't exist: Rename source
             $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")
                 ->execute([$target_name, $good_tulis_id]);
             echo "<li>Renamed 'Buku Tulis (Blank/Exercise)' to 'Buku Tulis (Exercise Books)'.</li>";
         }
         
    } else {
        echo "<li>Warning: Target category 'Buku Tulis (Blank/Exercise)' not found.</li>";
    }

    // 4. MERGE or RENAME "Buku Aktiviti (Subject/Activity)" -> "Buku Aktiviti (Activity Books)"
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = 'Buku Aktiviti (Subject/Activity)'");
    $stmt->execute();
    $good_aktiviti_id = $stmt->fetchColumn();
    
    if ($good_aktiviti_id) {
        $target_name_act = 'Buku Aktiviti (Activity Books)';
        
        // Check if target exists
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $stmt->execute([$target_name_act]);
        $target_act_id = $stmt->fetchColumn();
        
        if ($target_act_id) {
             // Target exists: Move items
             $mv = $pdo->prepare("UPDATE products SET category_id = ? WHERE category_id = ?");
             $mv->execute([$target_act_id, $good_aktiviti_id]);
             
             // Delete source
             $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$good_aktiviti_id]);
             echo "<li>Merged 'Buku Aktiviti (Subject/Activity)' items into existing 'Buku Aktiviti (Activity Books)'.</li>";
             
             $good_aktiviti_id = $target_act_id; // Update for PAFA insertion
        } else {
            // Rename
            $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")
                ->execute([$target_name_act, $good_aktiviti_id]);
            echo "<li>Renamed 'Buku Aktiviti (Subject/Activity)' to 'Buku Aktiviti (Activity Books)'.</li>";
        }
        
        // 5. TAMBAH PAFA RM3.20
        // Update/Insert PAFA items into this category
        $forms = ['Ting. 1', 'Ting. 2', 'Ting. 3', 'Ting. 4', 'Ting. 5'];
        
        // Remove conflicts first
        $pdo->prepare("DELETE FROM products WHERE (name LIKE 'Buku PAFA%' OR name LIKE 'Buku Aktiviti PAFA%') AND category_id = ?")->execute([$good_aktiviti_id]);
        
        foreach ($forms as $f) {
            $name = "Buku Aktiviti PAFA $f";
            $sku = "BK-PAFA-" . str_replace(['Ting. ', ' '], '', $f);
            $price = 3.20;
            $cost = 2.00; // estimated
            
            // Check global SKU conflict
             $check = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
             $check->execute([$sku]);
             if ($check->fetch()) {
                 // Delete global conflict (likely from erased category) or Update?
                 // Update is safer
                 $pdo->prepare("UPDATE products SET name=?, category_id=?, price_sale=?, price_cost=? WHERE sku=?")
                     ->execute([$name, $good_aktiviti_id, $price, $cost, $sku]);
             } else {
                 $pdo->prepare("INSERT INTO products (name, sku, category_id, price_cost, price_sale, stock_quantity, supplier_id) VALUES (?, ?, ?, ?, ?, 50, 1)")
                     ->execute([$name, $sku, $good_aktiviti_id, $cost, $price]);
             }
        }
        echo "<li>Added/Updated PAFA books @ RM3.20.</li>";
        
    } else {
        echo "<li>Warning: Target 'Buku Aktiviti (Subject/Activity)' not found.</li>";
    }

    $pdo->commit();
    echo "<h3>✅ Cleanup Complete!</h3>";
    echo "<p>Categories should now be clean: 'Buku Tulis (Exercise Books)' and 'Buku Aktiviti (Activity Books)'.</p>";
    echo "<br><a href='transactions/stock_out.php'>Check POS</a>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
