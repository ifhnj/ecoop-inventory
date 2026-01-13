<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

$search = $_GET['search'] ?? '';
$cat_filter = $_GET['category'] ?? '';
$low_stock = (isset($_GET['low_stock']) && $_GET['low_stock'] == '1') ? 1 : 0;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50; 
$offset = ($page - 1) * $limit;

// Fetch Categories for Filter
$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
// Fetch Suppliers for Filter
$suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll();

// Build Query
$where = "WHERE (p.name LIKE ? OR p.sku LIKE ?) AND p.status = 'active'";
$params = ["%$search%", "%$search%"];

if ($cat_filter) {
    $where .= " AND p.category_id = ?";
    $params[] = $cat_filter;
}

$supp_filter = $_GET['supplier'] ?? '';
if ($supp_filter) {
    $where .= " AND p.supplier_id = ?";
    $params[] = $supp_filter;
}

if ($low_stock) {
    $where .= " AND p.stock_quantity <= p.low_stock_threshold";
}

// Count Total
$count_sql = "SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id = c.id $where";
$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute($params);
$total_rows = $stmt_count->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Fetch Data
$sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN suppliers s ON p.supplier_id = s.id 
        $where
        ORDER BY p.name ASC
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="header-title" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding: 0 30px;">
    <h2>Inventory Management</h2>
    <div>
        <a href="create_bundle.php" class="btn btn-primary" style="background-color: #7209b7;"><i class="fas fa-layer-group"></i> Create Bundle</a>
        <a href="manage_categories.php" class="btn btn-primary" style="margin-right: 5px;"><i class="fas fa-list"></i> Manage Categories</a>
        <a href="create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Product</a>
    </div>
</div>

<div class="table-container">
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert" style="background-color: #d1fae5; color: #065f46; padding: 12px; margin-bottom: 20px; border-radius: 6px; border: 1px solid #a7f3d0;">
            <i class="fas fa-check-circle"></i> <?php echo $_SESSION['flash_message']; ?>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
    <?php endif; ?>

    <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <input type="text" name="search" class="form-control" placeholder="Search by name or SKU..." value="<?php echo htmlspecialchars($search); ?>" style="max-width: 250px;">
        
        <select name="category" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php foreach($cats as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $cat_filter == $c['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($c['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="supplier" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
            <option value="">All Suppliers</option>
            <?php foreach($suppliers as $s): ?>
                <option value="<?php echo $s['id']; ?>" <?php echo $supp_filter == $s['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($s['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; white-space: nowrap;">
            <input type="checkbox" name="low_stock" value="1" <?php echo $low_stock ? 'checked' : ''; ?> onchange="this.form.submit()">
            <span style="color: #ef476f; font-weight: bold;">Low Stock Only</span>
        </label>
    </form>

    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Supplier</th>
                <th>Cost</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr style="<?php echo $p['stock_quantity'] <= $p['low_stock_threshold'] ? 'background-color: #fff0f0;' : ''; ?>">
                <td><?php echo htmlspecialchars($p['sku']); ?></td>
                <td>
                    <?php if($p['stock_quantity'] <= $p['low_stock_threshold']): ?>
                        <i class="fas fa-exclamation-circle" style="color: #ef476f;" title="Low Stock"></i>
                    <?php endif; ?>
                    <?php echo htmlspecialchars($p['name']); ?>
                </td>
                <td><?php echo htmlspecialchars($p['category_name'] ?? '-'); ?></td>
                <td><small><?php echo htmlspecialchars($p['supplier_name'] ?? '-'); ?></small></td>
                <td><?php echo formatPrice($p['price_cost']); ?></td>
                <td><?php echo formatPrice($p['price_sale']); ?></td>
                <td>
                    <span style="font-weight: bold; <?php echo $p['stock_quantity'] <= $p['low_stock_threshold'] ? 'color: #ef476f;' : 'color: #1b4332;'; ?>">
                        <?php echo $p['stock_quantity']; ?>
                    </span>
                </td>
                <td>
                    <a href="edit.php?id=<?php echo $p['id']; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($cat_filter); ?>&supplier=<?php echo urlencode($supp_filter); ?>&page=<?php echo $page; ?>&low_stock=<?php echo $low_stock; ?>" class="btn btn-sm btn-primary" title="Edit"><i class="fas fa-edit"></i></a>
                    <a href="delete.php?id=<?php echo $p['id']; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($cat_filter); ?>&supplier=<?php echo urlencode($supp_filter); ?>&page=<?php echo $page; ?>&low_stock=<?php echo $low_stock; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')" title="Delete"><i class="fas fa-trash"></i></a>
                    <?php if($p['stock_quantity'] <= $p['low_stock_threshold']): ?>
                        <a href="../transactions/stock_in.php?prefill_id=<?php echo $p['id']; ?>" class="btn btn-sm btn-success" style="margin-left:5px;" title="Restock Now"><i class="fas fa-cart-plus"></i> Restock</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($products)): ?>
                <tr><td colspan="8" style="text-align:center;">No products found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div style="margin-top: 20px; display: flex; justify-content: center; gap: 5px;">
        <?php 
        function invPageUrl($p) {
            global $search, $cat_filter, $low_stock, $supp_filter;
            return "?search=" . urlencode($search) . "&category=" . urlencode($cat_filter) . "&supplier=" . urlencode($supp_filter) . "&low_stock=" . $low_stock . "&page=$p";
        }
        ?>
        
        <?php if ($page > 1): ?>
            <a href="<?php echo invPageUrl(1); ?>" class="btn btn-sm btn-secondary">&laquo; First</a>
            <a href="<?php echo invPageUrl($page - 1); ?>" class="btn btn-sm btn-secondary">Prev</a>
        <?php endif; ?>
        
        <span style="padding: 8px 12px; background: #e5e7eb; border-radius: 4px;">
            Page <?php echo $page; ?> of <?php echo $total_pages; ?>
        </span>
        
        <?php if ($page < $total_pages): ?>
            <a href="<?php echo invPageUrl($page + 1); ?>" class="btn btn-sm btn-secondary">Next</a>
            <a href="<?php echo invPageUrl($total_pages); ?>" class="btn btn-sm btn-secondary">Last &raquo;</a>
        <?php endif; ?>
    </div>
    <div style="text-align: center; margin-top: 5px; color: #666; font-size: 0.9em;">
        Total Records: <?php echo number_format($total_rows); ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
