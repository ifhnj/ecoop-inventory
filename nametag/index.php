<?php
// nametag/index.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

// Get stats
$stats = $pdo->query("SELECT form_level, COUNT(*) as count FROM nametag_orders WHERE status = 'pending' GROUP BY form_level ORDER BY form_level")->fetchAll(PDO::FETCH_KEY_PAIR);
$total_pending = $pdo->query("SELECT COUNT(*) FROM nametag_orders WHERE status = 'pending'")->fetchColumn();

// Get list
$stmt = $pdo->query("SELECT * FROM nametag_orders WHERE status = 'pending' ORDER BY created_at ASC");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2>📛 Tempahan Nametag (Nametag Orders)</h2>
        <p class="text-muted">Manage student nametag orders. Minimum 10 orders required to notify supplier.</p>
    </div>
    <div class="col-md-4 text-end">
        <a href="history.php" class="btn btn-info text-white me-2"><i class="fas fa-history"></i> History</a>
        <a href="add_order.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Order</a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <?php for($i=1; $i<=5; $i++): ?>
    <div class="col">
        <div class="card bg-light">
            <div class="card-body text-center p-2">
                <h6 class="text-muted mb-1">Form <?php echo $i; ?></h6>
                <h4 class="mb-0 fw-bold"><?php echo $stats[$i] ?? 0; ?></h4>
            </div>
        </div>
    </div>
    <?php endfor; ?>
    <div class="col">
        <div class="card bg-warning text-dark">
            <div class="card-body text-center p-2">
                <h6 class="mb-1">Total Pending</h6>
                <h4 class="mb-0 fw-bold"><?php echo $total_pending; ?></h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-list"></i> Pending List</h5>
        
        <?php if($total_pending >= 10): ?>
            <a href="submit_batch.php" class="btn btn-success">
                <i class="fas fa-paper-plane"></i> Submit & Notify Supplier (<?php echo $total_pending; ?>)
            </a>
        <?php else: ?>
            <button class="btn btn-secondary" disabled title="Minimum 10 orders required">
                <i class="fas fa-lock"></i> Submit (Need <?php echo 10 - $total_pending; ?> more)
            </button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Student Name</th>
                    <th>Class</th>
                    <th>Form</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($orders)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No pending orders.</td></tr>
                <?php else: ?>
                    <?php foreach($orders as $o): ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($o['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($o['student_name']); ?></td>
                        <td><?php echo htmlspecialchars($o['student_class']); ?></td>
                        <td><span class="badge bg-info">Form <?php echo $o['form_level']; ?></span></td>
                        <td><span class="badge bg-warning text-dark"><?php echo ucfirst($o['status']); ?></span></td>
                        <td>
                            <a href="edit_order.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                            <a href="delete_order.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this order?');"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
