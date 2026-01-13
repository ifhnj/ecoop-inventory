<?php
// nametag/add_order.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['student_name']);
    $class = trim($_POST['student_class']);
    $form = (int)$_POST['form_level'];
    
    if (empty($name) || empty($class)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO nametag_orders (student_name, student_class, form_level) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $class, $form])) {
            $success = "Order added successfully!";
        } else {
            $error = "Database error.";
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle"></i> New Nametag Order</h5>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?> <a href="index.php">View List</a></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label>Student Name (Full Name)</label>
                        <input type="text" name="student_name" class="form-control" required placeholder="e.g. AHMAD ALBABA BIN ALI" style="text-transform: uppercase;">
                        <small class="text-muted">Please double check spelling.</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Form Level</label>
                                <select name="form_level" class="form-select" required>
                                    <option value="1">Form 1</option>
                                    <option value="2">Form 2</option>
                                    <option value="3">Form 3</option>
                                    <option value="4">Form 4</option>
                                    <option value="5">Form 5</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Class Name</label>
                                <input type="text" name="student_class" class="form-control" required placeholder="e.g. 1 BESTARI">
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Save Order</button>
                        <a href="index.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
