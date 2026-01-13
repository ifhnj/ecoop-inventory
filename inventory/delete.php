<?php
// inventory/delete.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php'; // Starts Session

requireRole(['admin', 'staff']);

$id = $_GET['id'] ?? 0;

if ($id) {
    // Check if used in transactions
    $check = $pdo->prepare("SELECT COUNT(*) FROM transaction_items WHERE product_id = ?");
    $check->execute([$id]);
    $usage = $check->fetchColumn();
    
    if ($usage > 0) {
        // SOFT DELETE: Archive and Release SKU
        // Get current SKU first
        $curr = $pdo->prepare("SELECT sku FROM products WHERE id = ?");
        $curr->execute([$id]);
        $sku = $curr->fetchColumn();

        $new_sku = $sku . "_DEL_" . time(); // Append timestamp to free up original SKU

        $archive = $pdo->prepare("UPDATE products SET status = 'inactive', sku = ? WHERE id = ?");
        $archive->execute([$new_sku, $id]);

        $msg = "Item archived (History preserved). SKU released for reuse.";
    } else {
        // HARD DELETE: Safe to remove completely
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $msg = "Item permanently deleted.";
    }
}

// Prevent caching
// Capture Filter Params to preserve state
$filter_params = [
    'search' => $_GET['search'] ?? '',
    'category' => $_GET['category'] ?? '',
    'supplier' => $_GET['supplier'] ?? '', 
    'page' => $_GET['page'] ?? 1,
    'low_stock' => $_GET['low_stock'] ?? 0
];
$query_string = http_build_query($filter_params);

$_SESSION['flash_message'] = $msg;
header("Location: index.php?$query_string");
exit();
?>
