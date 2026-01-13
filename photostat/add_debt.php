<?php
// photostat/add_debt.php
require_once __DIR__ . '/../includes/header.php';

$teachers = $pdo->query("SELECT * FROM teachers ORDER BY id ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = $_POST['teacher_id'];
    $amount = $_POST['amount'];
    $copies = (int)$_POST['copies'];
    $description = $_POST['description'];
    $date = $_POST['date']; // Allow backdating

    try {
        $pdo->beginTransaction();

        // Check for existing credit balance
        $stmt = $pdo->prepare("SELECT credit_balance FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        $credit = $stmt->fetchColumn() ?: 0;
        
        $paid_from_credit = 0;
        $is_paid = 0;

        if ($credit > 0) {
            if ($credit >= $amount) {
                // Fully covered by credit
                $paid_from_credit = $amount;
                $new_credit = $credit - $amount;
                $is_paid = 1;
            } else {
                // Partially covered
                $paid_from_credit = $credit;
                $new_credit = 0;
            }
            
            // Deduct from teacher's credit
            $pdo->prepare("UPDATE teachers SET credit_balance = ? WHERE id = ?")->execute([$new_credit, $teacher_id]);
        }

        // Insert Debt Record
        $stmt = $pdo->prepare("INSERT INTO photostat_debts (teacher_id, amount, amount_paid, is_paid, copies, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$teacher_id, $amount, $paid_from_credit, $is_paid, $copies, $description, $date . ' ' . date('H:i:s')]);
        
        $pdo->commit();
        
        $msg = "Debt Recorded!";
        if ($paid_from_credit > 0) {
            $msg .= " (RM " . number_format($paid_from_credit, 2) . " deducted from credit)";
        }
        echo "<script>alert('$msg'); window.location='index.php';</script>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
}
?>

<div class="table-container" style="max-width: 600px; margin: 30px auto;">
    <h2>Add Photostat Debt</h2>
    <form method="POST">
        <div class="form-group">
            <label>Cari Nama Guru</label>
            <input class="form-control" list="teacherOptions" name="teacher_name_input" id="teacherInput" placeholder="Taip untuk cari nama..." required onchange="setTeacherId()">
            <datalist id="teacherOptions">
                <?php foreach ($teachers as $t): ?>
                    <option data-value="<?php echo $t['id']; ?>" value="<?php echo $t['id'] . ' ' . htmlspecialchars($t['name']); ?>"><?php echo htmlspecialchars($t['room_name']); ?></option>
                <?php endforeach; ?>
            </datalist>
            <input type="hidden" name="teacher_id" id="teacherIdHidden">
            
            <script>
                function setTeacherId() {
                    var val = document.getElementById("teacherInput").value;
                    var opts = document.getElementById("teacherOptions").childNodes;
                    for (var i = 0; i < opts.length; i++) {
                        if (opts[i].value === val) {
                            document.getElementById("teacherIdHidden").value = opts[i].getAttribute("data-value");
                            break;
                        }
                    }
                }
            </script>
        </div>

        <div class="form-group">
            <label>Number of Copies</label>
            <input type="number" name="copies" class="form-control" placeholder="e.g. 50">
        </div>

        <div class="form-group">
            <label>Amount (RM)</label>
            <input type="number" step="0.01" name="amount" class="form-control" required>
        </div>

        <div class="form-group">
            <label>Date</label>
            <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        </div>

        <div class="form-group">
            <label>Description (Optional)</label>
            <input type="text" name="description" class="form-control" placeholder="e.g. Exam Papers">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%">Save Record</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
