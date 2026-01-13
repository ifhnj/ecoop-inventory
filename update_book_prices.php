<?php
require_once 'config/database.php';

try {
    echo "<h2>🏷️ Updating Book Prices (RM10 - RM20)...</h2>";

    // 1. Get Category ID
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE '%Buku Aktiviti%'");
    $stmt->execute();
    $cat = $stmt->fetch();

    if (!$cat) {
        die("Category 'Buku Aktiviti' not found.");
    }

    // 2. Fetch All Items in Category
    $stmt = $pdo->prepare("SELECT id, name FROM products WHERE category_id = ?");
    $stmt->execute([$cat['id']]);
    $books = $stmt->fetchAll();

    $count = 0;
    foreach ($books as $book) {
        // SKIP PAFA
        if (stripos($book['name'], 'PAFA') !== false) {
            echo "Skipping {$book['name']} (Keeping RM 5.20)<br>";
            continue;
        }

        // Determine price based on keywords (simple heuristic to match the script updates)
        $price = 12.50; // Default
        
        if (stripos($book['name'], 'Matematik') !== false || stripos($book['name'], 'Sains') !== false) {
            $price = 15.50;
        }
        if (stripos($book['name'], 'Biologi') !== false || stripos($book['name'], 'Fizik') !== false || stripos($book['name'], 'Kimia') !== false) {
            $price = 18.50;
        }
        if (stripos($book['name'], 'Tambahan') !== false) {
            $price = 19.00;
        }
        if (stripos($book['name'], 'Sejarah') !== false) {
            $price = 13.50;
        }
        if (stripos($book['name'], 'Akaun') !== false) {
            $price = 16.50;
        }

        // Add small random variation? No, user said "set sendiri", clean numbers are better.

        $newCost = $price * 0.75;
        
        $upd = $pdo->prepare("UPDATE products SET price_sale = ?, price_cost = ? WHERE id = ?");
        $upd->execute([$price, $newCost, $book['id']]);
        $count++;
    }

    echo "<h3>✅ Updated Prices for $count Books.</h3>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
