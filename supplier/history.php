<?php
// supplier/history.php
require_once __DIR__ . '/../includes/header.php';
if ($_SESSION['role'] !== 'supplier') redirect('../dashboard/index.php');
$user_id = $_SESSION['user_id'];

// Get Supplier ID
$stmt = $pdo->prepare("SELECT id FROM suppliers WHERE user_id = ?");
$stmt->execute([$user_id]);
$sid = $stmt->fetchColumn();

// Completed deliveries
$history = [];
if ($sid) {
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE supplier_id = ? AND type='in' AND delivery_status != 'pending' ORDER BY created_at DESC");
    $stmt->execute([$sid]);
    $history = $stmt->fetchAll();
}
?>

<h2><i class="fas fa-history"></i> Supply History</h2>
<p class="text-muted">Record of completed supplies and deliveries.</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>PO Number</th>
                    <th>Date Delivered</th>
                    <th>Items/Notes</th>
                    <th>Amount (RM)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($history)): ?>
                    <tr><td colspan="5" class="text-center py-4">No history yet.</td></tr>
                <?php else: ?>
                    <?php foreach($history as $h): ?>
                    <?php
                        // Fetch Items Summary
                        $stmt_items = $pdo->prepare("SELECT p.name, ti.quantity FROM transaction_items ti JOIN products p ON ti.product_id = p.id WHERE ti.transaction_id = ? LIMIT 3");
                        $stmt_items->execute([$h['id']]);
                        $items = $stmt_items->fetchAll();
                        
                        $item_summary = [];
                        foreach($items as $i) {
                            $item_summary[] = $i['quantity'] . "x " . $i['name'];
                        }
                        $summary_str = implode(", ", $item_summary);
                        
                        // Count total distinct items if more than 3
                        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM transaction_items WHERE transaction_id = ?");
                        $count_stmt->execute([$h['id']]);
                        $total_items = $count_stmt->fetchColumn();
                        if ($total_items > 3) $summary_str .= " + " . ($total_items - 3) . " more...";
                        
                        if (empty($summary_str)) $summary_str = $h['notes'] ?: "General Supply";
                    ?>
                    <tr>
                        <td><strong><?php echo $h['reference_no']; ?></strong></td>
                        <td><?php echo date('d M Y', strtotime($h['updated_at'] ?? $h['created_at'])); ?></td>
                        <td>
                            <span style="font-weight: 500; color: #374151;"><?php echo htmlspecialchars($summary_str); ?></span>
                            <?php if($h['notes']): ?>
                                <br><small class="text-muted"><i class="fas fa-sticky-note"></i> <?php echo htmlspecialchars($h['notes']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo number_format($h['total_amount'], 2); ?></td>
                        <td>
                            <span class="badge" style="background: <?php 
                                echo match($h['delivery_status']) {
                                    'delivered' => '#10b981',
                                    'cancelled' => '#ef4444',
                                    default => '#6b7280'
                                };
                            ?>">
                            <?php echo strtoupper($h['delivery_status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
