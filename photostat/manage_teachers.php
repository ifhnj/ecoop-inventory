<?php
// photostat/manage_teachers.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

// Handle Add Teacher
if (isset($_POST['add_teacher'])) {
    $name = $_POST['name'];
    $room = $_POST['room_name'];
    $stmt = $pdo->prepare("INSERT INTO teachers (name, room_name) VALUES (?, ?)");
    $stmt->execute([$name, $room]);
    echo "<script>alert('Teacher Added!'); window.location='manage_teachers.php';</script>";
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    echo "<script>alert('Teacher Deleted!'); window.location='manage_teachers.php';</script>";
}

$rooms = ['Bilik Guru Aster', 'Bilik Guru Lily', 'Bilik Pentadbir'];
$teachers = $pdo->query("SELECT * FROM teachers ORDER BY id ASC")->fetchAll();
?>

<div class="header-title" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding: 0 30px;">
    <h2>Manage Teachers</h2>
    <a href="index.php" class="btn btn-secondary">Back to Photostat</a>
</div>

<div class="table-container" style="display: flex; flex-wrap: wrap; gap: 20px;">
    <!-- Add Form -->
    <div style="flex: 1; min-width: 300px; background: #f9f9f9; padding: 20px; border-radius: 8px;">
        <h3>Add New Teacher</h3>
        <form method="POST">
            <div class="form-group">
                <label>Teacher Name</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Cikgu Maimunah" required>
            </div>
            <div class="form-group">
                <label>Room</label>
                <select name="room_name" class="form-control" required>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?php echo $r; ?>"><?php echo $r; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" name="add_teacher" class="btn btn-primary" style="width: 100%;">Add Teacher</button>
        </form>
    </div>

    <!-- List -->
    <div style="flex: 2; min-width: 300px;">
        <h3>Teacher List</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Room</th>
                    <th>Name</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teachers as $t): ?>
                <tr>
                    <td><?php echo $t['id']; ?></td>
                    <td><span class="status-badge"><?php echo $t['room_name']; ?></span></td>
                    <td><?php echo htmlspecialchars($t['name']); ?></td>
                    <td>
                        <a href="edit_teacher.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-warning me-2">Edit</a>
                        <a href="manage_teachers.php?delete=<?php echo $t['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete teacher? Records might be lost.')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
