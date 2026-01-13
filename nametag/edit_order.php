<?php
// nametag/edit_order.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('index.php');
}

// Fetch order
$stmt = $pdo->prepare("SELECT * FROM nametag_orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo "<div class='alert alert-danger'>Order not found.</div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Prevent editing if already submitted? Usually yes, but user said "takut salah tulis", probably in pending state.
if ($order['status'] !== 'pending') {
    echo "<div class='alert alert-warning'>Cannot edit submitted orders.</div>";
    echo "<a href='index.php' class='btn btn-secondary'>Back</a>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['student_name']);
    $class = trim($_POST['student_class']);
    $form = (int)$_POST['form_level'];

    if (empty($name) || empty($class)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("UPDATE nametag_orders SET student_name = ?, student_class = ?, form_level = ? WHERE id = ?");
        if ($stmt->execute([$name, $class, $form, $id])) {
            $success = "Order updated successfully!";
            // Refresh data
            $stmt = $pdo->prepare("SELECT * FROM nametag_orders WHERE id = ?");
            $stmt->execute([$id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Database error.";
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-edit"></i> Edit Nametag Order</h5>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?> <a href="index.php">Back to List</a></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label>Student Name</label>
                        <input type="text" name="student_name" class="form-control" required value="<?php echo htmlspecialchars($order['student_name']); ?>" style="text-transform: uppercase;">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Form Level</label>
                                <select name="form_level" class="form-select" required>
                                    <?php for($i=1; $i<=6; $i++): // Including Form 6 just in case ?>
                                        <option value="<?php echo $i; ?>" <?php echo $order['form_level'] == $i ? 'selected' : ''; ?>>Form <?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Class Name</label>
                                <input type="text" name="student_class" class="form-control" required value="<?php echo htmlspecialchars($order['student_class']); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-warning">Update Order</button>
                        <a href="index.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
