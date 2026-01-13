<?php
// supplier/delivery.php
require_once __DIR__ . '/../includes/header.php';
if ($_SESSION['role'] !== 'supplier') redirect('../dashboard/index.php');
$user_id = $_SESSION['user_id'];

$ref = $_GET['ref'] ?? '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ref_no = $_POST['reference_no'];
    $status = $_POST['status'];
    
    // Update
    // Verify ownership via Supplier ID
    $sid = $pdo->query("SELECT id FROM suppliers WHERE user_id = $user_id")->fetchColumn();
    
    if ($sid) {
        $stmt = $pdo->prepare("UPDATE transactions SET delivery_status = ?, updated_at = NOW() WHERE reference_no = ? AND supplier_id = ?");
        if ($stmt->execute([$status, $ref_no, $sid])) {
            $success = "Delivery status for $ref_no updated to " . ucfirst($status) . ".";
        } else {
             $success = "Error: Could not find order or permission denied.";
        }
    }
}
?>

<h2><i class="fas fa-truck"></i> Delivery Service</h2>
<p class="text-muted">Update delivery status for ongoing orders.</p>

<?php if($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label>PO Reference Number</label>
                        <input type="text" name="reference_no" class="form-control" value="<?php echo htmlspecialchars($ref); ?>" required placeholder="e.g. PO-KLG-001">
                    </div>
                    
                    <div class="mb-3">
                        <label>Update Status</label>
                        <select name="status" class="form-select">
                            <option value="shipped">Shipped (Dalam Perjalanan)</option>
                            <option value="delivered">Delivered (Sampai)</option>
                            <option value="delayed">Delayed (Tertangguh)</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="alert alert-info">
            <h5><i class="fas fa-info-circle"></i> Info</h5>
            <p>Please update the status to <b>Shipped</b> when items leave your warehouse.</p>
            <p>Update to <b>Delivered</b> once handed over to the school staff.</p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
