<?php
// inventory/delete_bundle.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if (isset($_GET['id'])) {
    $bundle_id = $_GET['id'];
    // Delete from product_bundles first (Foreign Key cascade might solve this but let's be safe)
    $pdo->prepare("DELETE FROM product_bundles WHERE parent_product_id = ?")->execute([$bundle_id]);
    
    // Check if we should delete the 'Product' entry itself for the bundle
    // Usually yes, if it's strictly a bundle item.
    $pdo->prepare("DELETE FROM products WHERE id = ? AND type = 'bundle'")->execute([$bundle_id]);
}

redirect('index.php');
?>
