<?php
// transactions/orders.php
require_once __DIR__ . '/../includes/header.php';

// Handle Receiving Stock
if (isset($_POST['receive_order_id'])) {
    $order_id = $_POST['receive_order_id'];
    
    try {
        $pdo->beginTransaction();
        
        // Check if already completed
        $stmt = $pdo->prepare("SELECT status FROM transactions WHERE id = ?");
        $stmt->execute([$order_id]);
        if ($stmt->fetchColumn() === 'completed') {
            throw new Exception("Order already completed.");
        }

        // Get Items
        $stmt = $pdo->prepare("SELECT * FROM transaction_items WHERE transaction_id = ?");
        $stmt->execute([$order_id]);
        $items = $stmt->fetchAll();

        // Update Stock
        foreach ($items as $item) {
            $update = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ?, price_cost = ? WHERE id = ?");
            $update->execute([$item['quantity'], $item['unit_price'], $item['product_id']]);
        }

        // Update Transaction Status
        $updateTx = $pdo->prepare("UPDATE transactions SET status = 'completed', delivery_status = 'delivered' WHERE id = ?");
        $updateTx->execute([$order_id]);

        $pdo->commit();
        echo "<script>alert('Stock Received! Inventory Updated.'); window.location='orders.php';</script>";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
}

// Fetch Pending Orders (Include all active states)
$pending = $pdo->query("SELECT t.*, u.full_name, s.name as supplier_name FROM transactions t JOIN users u ON t.user_id = u.id LEFT JOIN suppliers s ON t.supplier_id = s.id WHERE t.type = 'in' AND t.status IN ('pending', 'approved', 'processing', 'shipped', 'out_for_delivery') ORDER BY t.created_at DESC")->fetchAll();

// Fetch Completed Orders (Supply History)
$history = $pdo->query("SELECT t.*, u.full_name FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.type = 'in' AND t.status = 'completed' ORDER BY t.created_at DESC LIMIT 20")->fetchAll();

// Fetch Returns (Use LEFT JOIN to ensure they appear even if user is missing)
$returns = $pdo->query("SELECT t.*, COALESCE(u.full_name, 'Unknown User') as full_name FROM transactions t LEFT JOIN users u ON t.user_id = u.id WHERE t.type = 'return_out' ORDER BY t.created_at DESC LIMIT 20")->fetchAll();
?>

<div class="header-title" style="margin-bottom: 20px; padding: 0 30px;">
    <h2>Order Management (Supply Items)</h2>
    <div>
        <a href="stock_in.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Purchase Order</a>
    </div>
</div>

<div class="table-container" style="border-left: 5px solid #ffa500;">
    <h3>Pending Deliveries (Action Required)</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Reference</th>
                <th>Supplier</th>
                <th>Ordered By</th>
                <th>Payment</th>
                <th>Delivery Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pending as $p): ?>
            <tr>
                <td>#<?php echo $p['id']; ?></td>
                <td><?php echo date('d M Y', strtotime($p['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($p['reference_no']); ?></td>
                <td><small style="font-weight:bold; color:#555;"><?php echo htmlspecialchars($p['supplier_name'] ?? 'Unknown'); ?></small></td>
                <td><?php echo htmlspecialchars($p['full_name']); ?></td>
                <td><?php echo htmlspecialchars($p['payment_method']); ?></td>
                <td>
                    <?php 
                    $status = $p['delivery_status'] ?? 'pending';
                    if (empty($status)) $status = 'pending';

                    // Define Styles & Labels
                    $styles = [
                        'pending'           => ['bg' => '#fff7ed', 'text' => '#c2410c', 'label' => 'Waiting Supplier', 'icon' => 'fa-clock'],
                        'processing'        => ['bg' => '#eff6ff', 'text' => '#1d4ed8', 'label' => 'Supplier Accepted', 'icon' => 'fa-thumbs-up'],
                        'to_ship'           => ['bg' => '#e0f2fe', 'text' => '#0284c7', 'label' => 'Packing Orders', 'icon' => 'fa-box'],
                        'shipped'           => ['bg' => '#f3e8ff', 'text' => '#7e22ce', 'label' => 'Shipped', 'icon' => 'fa-shipping-fast'],
                        'out_for_delivery'  => ['bg' => '#ffedd5', 'text' => '#c2410c', 'label' => 'Out for Delivery', 'icon' => 'fa-truck'],
                        'arrived'           => ['bg' => '#d1fae5', 'text' => '#047857', 'label' => 'Arrived @ Location', 'icon' => 'fa-map-marker-alt'],
                        'delivered'         => ['bg' => '#ecfdf5', 'text' => '#047857', 'label' => 'Stock Received', 'icon' => 'fa-check-circle'],
                        'completed'         => ['bg' => '#ecfdf5', 'text' => '#047857', 'label' => 'Completed', 'icon' => 'fa-check-circle'],
                        'cancelled'         => ['bg' => '#fef2f2', 'text' => '#b91c1c', 'label' => 'Cancelled', 'icon' => 'fa-times-circle'],
                    ];

                    $style = $styles[$status] ?? ['bg' => '#f1f5f9', 'text' => '#475569', 'label' => strtoupper($status), 'icon' => 'fa-circle'];
                    ?>
                    
                    <span style="display:inline-flex; align-items:center; gap:5px; padding: 5px 10px; border-radius: 20px; font-weight: 600; font-size: 0.85rem; background: <?php echo $style['bg']; ?>; color: <?php echo $style['text']; ?>;">
                        <i class="fas <?php echo $style['icon']; ?>"></i> 
                        <?php echo $style['label']; ?>
                    </span>
                </td>
                <td>
                    <div style="display: flex; gap: 5px; align-items: center;">
                        <a href="view_order_details.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-info text-white" title="View Details" style="border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-eye"></i>
                        </a>
                        
                        <?php if (in_array($status, ['shipped', 'out_for_delivery', 'arrived'])): ?>
                        <a href="receive_stock.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary" title="Receive Stock" style="border-radius: 20px; padding: 4px 12px; font-size: 0.8rem;">
                            <i class="fas fa-box-open"></i> Receive
                        </a>
                        <?php else: ?>
                        <span class="text-muted small" style="font-style: italic; margin-left: 5px;">
                            <i class="fas fa-spinner fa-spin"></i> In Progress
                        </span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($pending)): ?>
                <tr><td colspan="7" style="text-align:center;">No pending orders.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </table>
</div>

<div class="table-container" style="border-left: 5px solid #ef4444; margin-top: 30px;">
    <h3><i class="fas fa-undo"></i> Returns to Supplier</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Reference</th>
                <th>Reason (Notes)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($returns as $r): ?>
            <tr>
                <td>#<?php echo $r['id']; ?></td>
                <td><?php echo date('d M Y', strtotime($r['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($r['reference_no']); ?></td>
                <td><?php echo htmlspecialchars($r['notes']); ?></td>
                <td>
                    <?php 
                    $rst = $r['delivery_status'] ?: $r['status'];
                    $rcol = match($rst) {
                        'pending' => '#f59e0b',
                        'processing' => '#3b82f6',
                        'completed','delivered' => '#10b981',
                        default => '#666'
                    };
                    $rtxt = strtoupper($rst);
                    if($rst == 'processing') $rtxt = 'READY FOR PICKUP';
                    if(in_array($rst, ['completed','delivered'])) $rtxt = 'RETURNED';
                    ?>
                    <span class="badge" style="background: <?php echo $rcol; ?>; color: white;">
                        <?php echo $rtxt; ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($returns)): ?>
                <tr><td colspan="5" class="text-center">No returns found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="table-container" style="margin-top: 30px;">
    <h3>Supply History (Completed)</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Reference</th>
                <th>Received By</th>
                <th>Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history as $h): ?>
            <tr>
                <td>#<?php echo $h['id']; ?></td>
                <td><?php echo date('d M Y', strtotime($h['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($h['reference_no']); ?></td>
                <td><?php echo htmlspecialchars($h['received_by'] ?? '-'); ?></td>
                <td><?php echo formatPrice($h['total_amount']); ?></td>
                <td>
                    <span class="status-badge status-in">STOCK RECEIVED</span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
