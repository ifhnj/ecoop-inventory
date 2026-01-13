<?php
// nametag/history.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

// Get Batches (Grouped)
$stmt = $pdo->query("
    SELECT batch_id, MAX(updated_at) as date, COUNT(*) as count 
    FROM nametag_orders 
    WHERE status != 'pending' 
    GROUP BY batch_id 
    ORDER BY date DESC
");
$batches = $stmt->fetchAll(PDO::FETCH_ASSOC);

$has_data = !empty($batches);
?>

<div class="row align-items-center mb-4 px-3">
    <div class="col">
        <h2>Nametag Order History</h2>
    </div>
    <div class="col-auto">
        <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>

<div class="container-fluid px-3">
    
    <?php if (!$has_data): ?>
        <p class="text-muted">No history found.</p>
    <?php else: ?>

        <?php foreach ($batches as $b): ?>
            <?php 
                $is_legacy = empty($b['batch_id']);
                $display_title = $is_legacy ? "Previous Orders (Legacy)" : "Batch #" . $b['batch_id'];
                $date_display = date('d/m/Y h:i A', strtotime($b['date']));
                
                // Load details
                $stmt_d = $pdo->prepare("SELECT * FROM nametag_orders WHERE batch_id " . ($b['batch_id'] ? "= ?" : "IS NULL") . " ORDER BY form_level, student_name");
                if($b['batch_id']) $stmt_d->execute([$b['batch_id']]);
                else $stmt_d->execute();
                $details = $stmt_d->fetchAll();
            ?>

            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?php echo $display_title; ?></strong>
                        <span class="text-muted mx-2">|</span>
                        <small><?php echo $date_display; ?></small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3" style="width: 50px;">#</th>
                                <th>Student Name</th>
                                <th>Class</th>
                                <th>Form</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i=1; foreach($details as $d): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?php echo $i++; ?></td>
                                <td><?php echo htmlspecialchars($d['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($d['student_class']); ?></td>
                                <td><?php echo $d['form_level']; ?></td>
                                <td>
                                    <?php if($d['status'] == 'submitted'): ?>
                                        <span class="badge bg-secondary">Submitted</span>
                                    <?php elseif($d['status'] == 'received'): ?>
                                        <span class="badge bg-success">Received</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border"><?php echo $d['status']; ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
