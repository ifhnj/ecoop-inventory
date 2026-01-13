<?php
// supplier/orders.php
require_once __DIR__ . '/../includes/header.php';
if ($_SESSION['role'] !== 'supplier') redirect('../dashboard/index.php');
$user_id = $_SESSION['user_id'];

// 1. Get Supplier ID linked to this User
$stmt = $pdo->prepare("SELECT id, name FROM suppliers WHERE user_id = ?");
$stmt->execute([$user_id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    echo "<div style='padding:50px; text-align:center;'><h2>⛔ Access Denied</h2><p>Your account is not linked to any Supplier Profile.</p></div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$supplier_id = $supplier['id'];

// 2. Get Incoming Orders (POs from Store) -> type="in"
$stmt = $pdo->prepare("
    SELECT t.*, 
    (SELECT COUNT(*) FROM transaction_items WHERE transaction_id = t.id) as item_count
    FROM transactions t 
    WHERE t.supplier_id = ? AND t.type = 'in'
    ORDER BY t.created_at DESC
");
$stmt->execute([$supplier_id]);
$orders = $stmt->fetchAll();

// 3. Get Return Requests (Stock Returning to Supplier) -> type="return_out"
$stmt = $pdo->prepare("
    SELECT t.*, 
    (SELECT COUNT(*) FROM transaction_items WHERE transaction_id = t.id) as item_count
    FROM transactions t 
    WHERE t.supplier_id = ? AND t.type = 'return_out'
    ORDER BY t.created_at DESC
");
$stmt->execute([$supplier_id]);
$returns = $stmt->fetchAll();
?>

<div class="header-title" style="padding: 0 30px;">
    <h2><i class="fas fa-boxes" style="color: #3b82f6;"></i> Order Management</h2>
    <p class="text-muted">Track and fulfilling orders from Koperasi.</p>
</div>



<div class="content-container" style="padding: 20px 30px; max-width: 1200px;">
    
    <div class="card" style="box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); margin-bottom: 30px;">
        <h3 style="padding: 20px; border-bottom: 1px solid #eee; margin: 0; background: #f8fafc; color: #334155;">Purchase Orders (New Stock)</h3>
        <table>
            <thead>
                <tr>
                    <th>Ref No</th>
                    <th>Date</th>
                    <th>Items</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($orders)): ?>
                    <tr><td colspan="5" class="text-center">No orders found.</td></tr>
                <?php else: ?>
                    <?php foreach($orders as $o): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($o['reference_no']); ?></strong></td>
                        <td><?php echo date('d M Y', strtotime($o['created_at'])); ?></td>
                        <td><?php echo $o['item_count']; ?> Items</td>
                        <td>
                             <span class="badge" style="background: 
                                <?php echo match($o['delivery_status']) {
                                    'pending' => '#f59e0b', 
                                    'processing' => '#3b82f6', 
                                    'to_ship' => '#0ea5e9',
                                    'shipped','out_for_delivery' => '#f59e0b', 
                                    'arrived' => '#10b981',
                                    'completed','delivered' => '#10b981', 
                                    'cancelled' => '#ef4444', 
                                    default => '#64748b'}; ?>; color: white;">
                                <?php echo strtoupper(str_replace('_', ' ', $o['delivery_status'])); ?>
                            </span>
                        </td>
                        <td>
                             <a href="view_order.php?ref=<?php echo $o['reference_no']; ?>" class="btn btn-sm btn-primary">Manage</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card" style="box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border-top: 5px solid #ef4444;">
        <h3 style="padding: 20px; border-bottom: 1px solid #eee; margin: 0; background: #fff1f2; color: #be123c;">Return Requests (To Pickup)</h3>
        <table>
            <thead>
                <tr>
                    <th>Ref No</th>
                    <th>Date</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($returns)): ?>
                    <tr><td colspan="5" class="text-center">No return requests.</td></tr>
                <?php else: ?>
                    <?php foreach($returns as $r): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($r['reference_no']); ?></strong></td>
                        <td><?php echo date('d M Y', strtotime($r['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($r['notes']); ?></td>
                        <td>
                            <?php 
                            $r_label = strtoupper($r['status']);
                            if ($r['status'] == 'processing') $r_label = 'ACCEPTED (TO PICKUP)';
                            if ($r['status'] == 'completed') $r_label = 'RETURNED';
                            ?>
                            <span class="badge" style="background: 
                                <?php echo match($r['status']) {
                                    'pending' => '#f59e0b', 'processing' => '#3b82f6', 
                                    'completed' => '#10b981', 
                                    'cancelled' => '#ef4444', default => '#64748b'}; ?>; color: white;">
                                <?php echo $r_label; ?>
                            </span>
                        </td>
                        <td>
                             <a href="view_order.php?ref=<?php echo $r['reference_no']; ?>" class="btn btn-sm btn-danger">Manage Return</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
