<?php
require_once 'config/database.php';

$catName = '%Makanan%'; // Matches 'Minuman & Makanan' or 'Makanan & Minuman'
$stmt = $pdo->prepare("SELECT id, name FROM categories WHERE name LIKE ?");
$stmt->execute([$catName]);
$cat = $stmt->fetch();

if ($cat) {
    echo "Found Category: " . $cat['name'] . " (ID: " . $cat['id'] . ")<br>";
    echo "<h3>Products in this category:</h3><ul>";
    
    $prods = $pdo->prepare("SELECT id, name FROM products WHERE category_id = ?");
    $prods->execute([$cat['id']]);
    $items = $prods->fetchAll();
    
    if (count($items) > 0) {
        foreach ($items as $p) {
            echo "<li>" . $p['name'] . "</li>";
        }
    } else {
        echo "<li>(Empty)</li>";
    }
    echo "</ul>";
} else {
    echo "Category not found.";
}
?>
