<?php
// supplier/dashboard.php
require_once __DIR__ . '/../includes/header.php';

// Ensure only supplier
if ($_SESSION['role'] !== 'supplier') {
    redirect('../dashboard/index.php');
}

$user_id = $_SESSION['user_id'];

// Stats
// Get Linked Supplier ID
$stmt = $pdo->prepare("SELECT id FROM suppliers WHERE user_id = ?");
$stmt->execute([$user_id]);
$supplier_id = $stmt->fetchColumn();

if ($supplier_id) {
    // Count Orders assigned TO this supplier
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE type='in' AND delivery_status='pending' AND supplier_id = ?");
    $stmt->execute([$supplier_id]);
    $pending_count = $stmt->fetchColumn();
} else {
    $pending_count = 0;
}

// Notifications
$notifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$notifs->execute([$user_id]);
$notifications = $notifs->fetchAll();
?>



<div class="stats-grid" style="grid-template-columns: repeat(2, 1fr) !important; gap: 20px;">
    <!-- 1. Orders -->
    <div class="stat-card" style="border-top: 4px solid #3b82f6; cursor: pointer;" onclick="window.location='orders.php'">
        <h3><i class="fas fa-exchange-alt"></i> Online Transactions</h3>
        <p class="label">Manage items ordered by Koperasi</p>
        <span class="badge bg-primary">
            <?php echo $pending_count > 0 ? "View Orders ($pending_count Pending)" : "View Orders"; ?>
        </span>
    </div>



    <!-- 3. History -->
    <div class="stat-card" style="border-top: 4px solid #10b981; cursor: pointer;" onclick="window.location='history.php'">
        <h3><i class="fas fa-history"></i> Supply History</h3>
        <p class="label">View past completed supplies</p>
        <span class="badge bg-success">Records</span>
    </div>

    <!-- 4. Notifications -->
    <div class="stat-card" style="border-top: 4px solid #ef4444; cursor: pointer;" onclick="window.location='notifications.php'">
        <h3><i class="fas fa-bell"></i> Notifications</h3>
        <p class="label">Messages from Staff</p>
        <span class="badge bg-danger">Alerts</span>
    </div>
</div>

<div class="table-container">
    <h3>Notifications</h3>
    <div class="card" style="border: none; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="margin: 0; color: #111827;">Recent Notifications</h3>
            <a href="notifications.php" style="font-size: 0.9rem; color: #3b82f6; text-decoration: none; font-weight: 500;">View All &rarr;</a>
        </div>
        
        <?php if ($notifications): ?>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <?php foreach ($notifications as $n): ?>
                <div style="display: flex; gap: 15px; padding: 12px; border-radius: 8px; background: <?php echo $n['is_read'] ? '#f9fafb' : '#f0fdf4'; ?>; border: 1px solid <?php echo $n['is_read'] ? '#e5e7eb' : '#bbf7d0'; ?>;">
                    <div style="color: <?php echo $n['is_read'] ? '#9ca3af' : '#10b981'; ?>;">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div style="flex: 1;">
                        <p style="margin: 0 0 4px 0; font-size: 0.95rem; color: #374151; font-weight: 500;">
                            <?php echo htmlspecialchars($n['message']); ?>
                        </p>
                        <small style="color: #6b7280; font-size: 0.8rem;">
                            <?php echo date('d M Y H:i', strtotime($n['created_at'])); ?>
                        </small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 20px; color: #9ca3af;">
                <i class="far fa-bell-slash"></i> No new notifications
            </div>
        <?php endif; ?>
    </div>
    <!-- Removed Table -->
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
