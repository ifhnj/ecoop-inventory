<?php
require_once __DIR__ . '/../includes/header.php';

if (!isset($_GET['id'])) {
    redirect('orders.php');
}

$order_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT t.*, u.full_name as created_by, s.name as supplier_name, s.phone as supplier_phone, s.email as supplier_email 
                       FROM transactions t 
                       LEFT JOIN users u ON t.user_id = u.id 
                       LEFT JOIN suppliers s ON t.supplier_id = s.id 
                       WHERE t.id = ?");
$stmt->execute([$order_id]);
$txn = $stmt->fetch();

if (!$txn) {
    echo "<script>alert('Order not found.'); window.location='orders.php';</script>";
    exit;
}

// Get Items
$items_stmt = $pdo->prepare("SELECT ti.*, p.name, p.sku 
                             FROM transaction_items ti 
                             LEFT JOIN products p ON ti.product_id = p.id 
                             WHERE ti.transaction_id = ?");
$items_stmt->execute([$order_id]);
$items = $items_stmt->fetchAll();
?>

<div class="header-title" style="margin-bottom: 20px; padding: 0 30px;">
    <h2>Order Details #<?php echo $txn['id']; ?></h2>
    <div>
        <a href="orders.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        <?php if (in_array($txn['delivery_status'], ['shipped', 'out_for_delivery', 'arrived'])): ?>
            <a href="receive_stock.php?id=<?php echo $txn['id']; ?>" class="btn btn-primary"><i class="fas fa-box-open"></i> Receive Stock</a>
        <?php endif; ?>
    </div>
</div>

<div class="container-fluid" style="padding: 0 30px;">
    <div class="row mb-4">
        <!-- Supplier Info -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-light fw-bold">Supplier Information</div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($txn['supplier_name'] ?? 'Unknown Supplier'); ?></h5>
                    <p class="mb-1"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($txn['supplier_phone'] ?? '-'); ?></p>
                    <p class="mb-1"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($txn['supplier_email'] ?? '-'); ?></p>
                </div>
            </div>
        </div>
        <!-- Order Info -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-light fw-bold">Order Summary</div>
                <div class="card-body">
                    <p class="mb-1"><strong>Reference:</strong> <?php echo htmlspecialchars($txn['reference_no']); ?></p>
                    <p class="mb-1"><strong>Date:</strong> <?php echo date('d M Y, h:i A', strtotime($txn['created_at'])); ?></p>
                    <p class="mb-1"><strong>Status:</strong> 
                        <span class="badge bg-info text-dark"><?php echo strtoupper(str_replace('_', ' ', $txn['status'])); ?></span>
                    </p>
                    <p class="mb-1"><strong>Total Amount:</strong> RM <?php echo number_format($txn['total_amount'], 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">Items Ordered</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Product / SKU</th>
                        <th class="text-center">Quantity</th>
                        <th class="text-end">Unit Cost (RM)</th>
                        <th class="text-end">Subtotal (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $count = 1; foreach($items as $item): ?>
                    <tr>
                        <td><?php echo $count++; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars($item['sku']); ?></small>
                        </td>
                        <td class="text-center"><?php echo $item['quantity']; ?></td>
                        <td class="text-end"><?php echo number_format($item['unit_price'], 2); ?></td>
                        <td class="text-end"><?php echo number_format($item['subtotal'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Grand Total:</td>
                        <td class="text-end fw-bold">RM <?php echo number_format($txn['total_amount'], 2); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
