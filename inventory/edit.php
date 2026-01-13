<?php
// inventory/edit.php
require_once __DIR__ . '/../includes/header.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

// Capture Filter Params
$filter_params = [
    'search' => $_GET['search'] ?? '',
    'category' => $_GET['category'] ?? '',
    'supplier' => $_GET['supplier'] ?? '', // Add supplier filter support
    'page' => $_GET['page'] ?? 1,
    'low_stock' => $_GET['low_stock'] ?? 0
];
$query_string = http_build_query($filter_params);

if (!$product) {
    redirect("index.php?$query_string");
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sku = $_POST['sku'];
    $name = $_POST['name'];
    $category_id = $_POST['category_id'] ?: null;
    $supplier_id = $_POST['supplier_id'] ?: null;
    $price_cost = $_POST['price_cost'];
    $price_sale = $_POST['price_sale'];
    $low_stock = $_POST['low_stock'];

    // Retrieve preserved filters from POST
    $saved_filters = [
        'search' => $_POST['f_search'] ?? '',
        'category' => $_POST['f_category'] ?? '',
        'supplier' => $_POST['f_supplier'] ?? '',
        'page' => $_POST['f_page'] ?? 1,
        'low_stock' => $_POST['f_low_stock'] ?? 0
    ];
    $redirect_query = http_build_query($saved_filters);

    // Adjustment Logic
    $new_stock = (int)$_POST['stock_quantity'];
    $current_stock = (int)$product['stock_quantity'];
    
    try {
        $pdo->beginTransaction();

        // Update Product Info
        $stmt = $pdo->prepare("UPDATE products SET sku=?, name=?, category_id=?, supplier_id=?, price_cost=?, price_sale=?, low_stock_threshold=?, stock_quantity=? WHERE id=?");
        $stmt->execute([$sku, $name, $category_id, $supplier_id, $price_cost, $price_sale, $low_stock, $new_stock, $id]);

        // Record Adjustment if stock changed
        if ($new_stock !== $current_stock) {
            $diff = $new_stock - $current_stock;
            $type = 'adjustment';
            $ref = 'ADJ-' . uniqid();
            $note = "Manual adjustment via Edit Page (Old: $current_stock, New: $new_stock)";
            
            // Create Transaction
            $t = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, status, notes, total_amount, created_at) VALUES (?, ?, ?, 'completed', ?, 0, NOW())");
            $t->execute([$type, $ref, $_SESSION['user_id'], $note]);
            $tid = $pdo->lastInsertId();

            // Create Transaction Item
            $ti = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, 0, 0)");
            $ti->execute([$tid, $id, $diff]);
        }

        $pdo->commit();
        $_SESSION['flash_message'] = "Product <strong>" . htmlspecialchars($name) . "</strong> updated successfully.";
        redirect("index.php?$redirect_query");
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}
?>

<div class="table-container" style="max-width: 800px; margin: 30px auto;">
    <h2>Edit Product</h2>
    <?php if ($error): ?>
        <div class="alert" style="background-color: #fee2e2; color: #ef4444; padding: 10px; margin-bottom: 20px;"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <!-- Preserve Filters -->
        <input type="hidden" name="f_search" value="<?php echo htmlspecialchars($filter_params['search']); ?>">
        <input type="hidden" name="f_category" value="<?php echo htmlspecialchars($filter_params['category']); ?>">
        <input type="hidden" name="f_supplier" value="<?php echo htmlspecialchars($filter_params['supplier']); ?>">
        <input type="hidden" name="f_page" value="<?php echo htmlspecialchars($filter_params['page']); ?>">
        <input type="hidden" name="f_low_stock" value="<?php echo htmlspecialchars($filter_params['low_stock']); ?>">

        <div class="form-group">
            <label>SKU (Barcode)</label>
            <input type="text" name="sku" class="form-control" value="<?php echo htmlspecialchars($product['sku']); ?>" required>
        </div>
        <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required>
        </div>
        
        <div style="display: flex; gap: 20px;">
            <div class="form-group" style="flex: 1;">
                <label>Category</label>
                <select name="category_id" class="form-control">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $product['category_id'] == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>Supplier</label>
                <select name="supplier_id" class="form-control">
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?php echo $s['id']; ?>" <?php echo $product['supplier_id'] == $s['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($s['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="display: flex; gap: 20px;">
            <div class="form-group" style="flex: 1;">
                <label>Cost Price (RM)</label>
                <input type="number" step="0.01" name="price_cost" class="form-control" value="<?php echo $product['price_cost']; ?>" required>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>Selling Price (RM)</label>
                <input type="number" step="0.01" name="price_sale" class="form-control" value="<?php echo $product['price_sale']; ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label>Low Stock Threshold</label>
            <input type="number" name="low_stock" class="form-control" value="<?php echo $product['low_stock_threshold']; ?>">
        </div>
        
        <div class="form-group">
            <label>Current Stock (Quantity)</label>
            <input type="number" name="stock_quantity" class="form-control" value="<?php echo $product['stock_quantity']; ?>" required style="background-color: #fff; font-weight: bold;">
            <small style="color: #d97706;"><i class="fas fa-exclamation-triangle"></i> Changing this will create an "Adjustment" record automatically.</small>
        </div>

        <button type="submit" class="btn btn-primary">Update Product</button>
        <a href="index.php?<?php echo $query_string; ?>" class="btn" style="background: #eee;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
