<?php
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $type = $_POST['type'];
    $info = $_POST['reference_info']; // Class or Room
    
    $stmt = $pdo->prepare("INSERT INTO debtors (name, type, reference_info) VALUES (?, ?, ?)");
    $stmt->execute([$name, $type, $info]);
    
    echo "<script>alert('Registered successfully!'); window.location='index.php';</script>";
}
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-6">
        <div class="card shadow border-0" style="border-radius: 12px;">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-user-plus text-success me-2"></i> Register New Debtor</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Full Name</label>
                        <input type="text" name="name" class="form-control form-control-lg" placeholder="e.g. Ali Bin Abu" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Type</label>
                        <div class="d-flex gap-3">
                            <div class="form-check border p-3 rounded flex-grow-1">
                                <input class="form-check-input" type="radio" name="type" value="student" id="typeStudent" checked onclick="toggleInfo('student')">
                                <label class="form-check-label w-100" for="typeStudent">
                                    <i class="fas fa-user-graduate me-2"></i> Student
                                </label>
                            </div>
                            <div class="form-check border p-3 rounded flex-grow-1">
                                <input class="form-check-input" type="radio" name="type" value="teacher" id="typeTeacher" onclick="toggleInfo('teacher')">
                                <label class="form-check-label w-100" for="typeTeacher">
                                    <i class="fas fa-chalkboard-teacher me-2"></i> Teacher
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold" id="infoLabel">Class (Tingkatan & Kelas)</label>
                        <input type="text" name="reference_info" class="form-control" placeholder="e.g. 5 Bestari" required>
                        <div class="form-text">For teachers, enter Room Name (e.g. Bilik Guru A).</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-lg shadow-sm">Register</button>
                    <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleInfo(type) {
    const label = document.getElementById('infoLabel');
    if(type === 'student') {
        label.innerText = 'Class (Tingkatan & Kelas)';
        document.getElementsByName('reference_info')[0].placeholder = 'e.g. 5 Bestari';
    } else {
        label.innerText = 'Room / Department';
        document.getElementsByName('reference_info')[0].placeholder = 'e.g. Bilik Guru A';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
