<?php
// photostat/edit_teacher.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

if (!isset($_GET['id'])) {
    echo "<script>window.location='manage_teachers.php';</script>";
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    echo "Teacher not found.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $room = $_POST['room_name'];
    
    $stmt = $pdo->prepare("UPDATE teachers SET name = ?, room_name = ? WHERE id = ?");
    $stmt->execute([$name, $room, $id]);
    
    echo "<script>alert('Teacher Updated!'); window.location='manage_teachers.php';</script>";
}

$rooms = ['Bilik Guru Aster', 'Bilik Guru Lily', 'Bilik Pentadbir'];
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Edit Teacher</h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group mb-3">
                        <label>Teacher Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($teacher['name']); ?>" required>
                    </div>
                    
                    <div class="form-group mb-4">
                        <label>Room</label>
                        <select name="room_name" class="form-control" required>
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?php echo $r; ?>" <?php echo $teacher['room_name'] == $r ? 'selected' : ''; ?>>
                                    <?php echo $r; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="manage_teachers.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">Update Details</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
