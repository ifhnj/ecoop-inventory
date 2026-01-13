<?php
// inventory/create.php
require_once __DIR__ . '/../includes/header.php';

// Fetch Categories & Suppliers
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
    
    // Initial stock handling (Auto-create transaction)
    $initial_stock = (int)($_POST['initial_stock'] ?? 0);
    
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO products (sku, name, category_id, supplier_id, price_cost, price_sale, low_stock_threshold, stock_quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$sku, $name, $category_id, $supplier_id, $price_cost, $price_sale, $low_stock, $initial_stock]);
        $product_id = $pdo->lastInsertId();

        // If initial stock provided, create "Opening Balance" transaction
        if ($initial_stock > 0) {
            $ref = 'OPEN-' . time() . '-' . rand(100,999);
            $user_id = $_SESSION['user_id'] ?? 1;
            
            // 1. Transaction Header
            $t = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, total_amount, notes, created_at) VALUES ('in', ?, ?, ?, 'completed', 'delivered', ?, 'Initial Stock / Opening Balance', NOW())");
            
            // Calculate total value
            $total_val = $initial_stock * $price_cost;
            $t->execute([$ref, $user_id, $supplier_id, $total_val]);
            $tid = $pdo->lastInsertId();

            // 2. Transaction Item
            $ti = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $ti->execute([$tid, $product_id, $initial_stock, $price_cost, $total_val]);
        }

        $pdo->commit();
        $_SESSION['flash_message'] = "Product <strong>" . htmlspecialchars($name) . "</strong> created successfully" . ($initial_stock > 0 ? " with initial stock of $initial_stock." : ".");
        redirect('index.php');
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<div class="table-container" style="max-width: 800px; margin: 30px auto;">
    <h2>Add New Product</h2>
    <?php if ($error): ?>
        <div class="alert" style="background-color: #fee2e2; color: #ef4444; padding: 10px; margin-bottom: 20px;"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>SKU (Barcode)</label>
            <input type="text" name="sku" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        
        <div style="display: flex; gap: 20px;">
            <div class="form-group" style="flex: 1;">
                <label>Category</label>
                <select name="category_id" class="form-control">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>Supplier</label>
                <select name="supplier_id" class="form-control">
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="display: flex; gap: 20px;">
            <div class="form-group" style="flex: 1;">
                <label>Cost Price (RM)</label>
                <input type="number" step="0.01" name="price_cost" class="form-control" required>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>Selling Price (RM)</label>
                <input type="number" step="0.01" name="price_sale" class="form-control" required>
            </div>
        </div>

        <div class="form-group">
            <label>Low Stock Threshold (Alert Limit)</label>
            <input type="number" name="low_stock" class="form-control" value="10">
        </div>

        <div class="form-group">
            <label>Initial Stock Quantity</label>
            <input type="number" name="initial_stock" class="form-control" value="0" min="0" style="font-weight: bold; background-color: #f0fdf4; border-color: #86efac;">
            <small class="text-muted">System will automatically create an "Opening Balance" transaction for this amount.</small>
        </div>

        <button type="submit" class="btn btn-primary">Save Product</button>
        <a href="index.php" class="btn" style="background: #eee;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
