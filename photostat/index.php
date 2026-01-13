<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

// Get Selected Room Filter
$selected_room = $_GET['room'] ?? '';

// 1. Get List of Rooms (Distinct from Teachers)
$rooms = $pdo->query("SELECT DISTINCT room_name FROM teachers ORDER BY room_name")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('Bilik Pentadbir', $rooms)) {
    $rooms[] = 'Bilik Pentadbir';
}

// 2. Get Teachers with Total Debt Calculation
// We sum (amount - amount_paid) to get 'balance'.
// We ONLY show teachers who have debts OR belong to the selected room.
$sql = "SELECT t.*, 
        SUM(pd.amount - pd.amount_paid) as current_debt 
        FROM teachers t 
        LEFT JOIN photostat_debts pd ON t.id = pd.teacher_id 
        WHERE 1=1";

$params = [];
if ($selected_room) {
    $sql .= " AND t.room_name = ?";
    $params[] = $selected_room;
}

$sql .= " GROUP BY t.id ORDER BY t.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

// Calculate Grand Total Outstanding for display
$grand_total = 0;
foreach ($teachers as $t) {
    if ($t['current_debt'] > 0) $grand_total += $t['current_debt'];
}
?>

<div class="row">
    <!-- Sidebar / Filter -->
    <div class="col-md-3">
        <!-- Total Outstanding Card -->
        <div class="card bg-gradient-danger text-white text-center p-4 shadow mb-4" style="background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); border:none; border-radius: 15px;">
            <h6 class="text-uppercase" style="letter-spacing:1px; font-size: 0.75rem; opacity: 0.9;">Total Outstanding</h6>
            <h2 class="mb-0 fw-bold display-6">RM <?php echo number_format($grand_total, 2); ?></h2>
        </div>

        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow:hidden;">
            <div class="card-header bg-white border-bottom-0 pt-3 pb-2">
                <h6 class="mb-0 fw-bold text-muted text-uppercase" style="font-size:0.8rem;"><i class="fas fa-filter me-2"></i> Filter Room</h6>
            </div>
            <div class="list-group list-group-flush">
                <a href="index.php" class="list-group-item list-group-item-action border-0 <?php echo $selected_room == '' ? 'active fw-bold' : 'text-muted'; ?>" style="padding: 12px 20px;">
                    <i class="fas fa-layer-group me-2" style="width:20px; text-align:center;"></i> All Rooms
                </a>
                <?php foreach ($rooms as $r): ?>
                <a href="index.php?room=<?php echo urlencode($r); ?>" class="list-group-item list-group-item-action border-0 <?php echo $selected_room == $r ? 'active fw-bold' : 'text-muted'; ?>" style="padding: 12px 20px;">
                    <i class="fas fa-door-open me-2" style="width:20px; text-align:center;"></i> <?php echo htmlspecialchars($r); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Main List -->
    <div class="col-md-9">
        <div class="card shadow border-0" style="border-radius: 12px;">
            <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f0f0f0;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                     <h5 class="mb-0 fw-bold text-dark">
                        <?php echo $selected_room ? '<i class="fas fa-door-open text-primary me-2"></i>' . htmlspecialchars($selected_room) : '<i class="fas fa-users text-primary me-2"></i>All Teachers'; ?>
                    </h5>
                     <div>
                         <a href="manage_teachers.php" class="btn btn-sm btn-outline-secondary me-2"><i class="fas fa-users-cog"></i> Manage</a>
                         <a href="add_debt.php" class="btn btn-sm btn-primary px-3 shadow-sm" style="border-radius: 20px;"><i class="fas fa-plus"></i> Add Debt</a>
                    </div>
                </div>
                <!-- Search Bar -->
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" id="teacherSearch" class="form-control border-start-0 bg-light" placeholder="Cari nama cikgu..." onkeyup="filterTeachers()">
                </div>
            </div>

            <script>
            function filterTeachers() {
                var input, filter, table, tr, td, i, txtValue;
                input = document.getElementById("teacherSearch");
                filter = input.value.toUpperCase();
                table = document.querySelector(".table");
                tr = table.getElementsByTagName("tr");
                
                // Hide header if no match? No, keep header. Start from 1
                for (i = 1; i < tr.length; i++) {
                    // Column 0 is Name
                    td = tr[i].getElementsByTagName("td")[0];
                    if (td) {
                        txtValue = td.textContent || td.innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) {
                            tr[i].style.display = "";
                        } else {
                            tr[i].style.display = "none";
                        }
                    }       
                }
            }
            </script>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4 py-3">Teacher Name</th>
                            <th>Room</th>
                            <th>Current Debt</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $t): ?>
                        <tr style="cursor: pointer;" onclick="window.location='view_teacher.php?id=<?php echo $t['id']; ?>'">
                            <td class="ps-4 fw-bold text-dark">
                                <span class="badge bg-secondary me-2"><?php echo $t['id']; ?></span>
                                <?php echo htmlspecialchars($t['name']); ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($t['room_name']); ?></span></td>
                            <td>
                                <?php if ($t['current_debt'] > 0): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill" style="font-size: 0.85rem;">
                                        RM <?php echo number_format($t['current_debt'], 2); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill" style="font-size: 0.85rem;">
                                        <i class="fas fa-check-circle me-1"></i> Settled
                                    </span>
                                <?php endif; ?>

                                <?php 
                                $credit = isset($t['credit_balance']) ? $t['credit_balance'] : 0;
                                if ($credit > 0): 
                                ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill ms-2" style="font-size: 0.85rem;">
                                        Credit: RM <?php echo number_format($credit, 2); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="view_teacher.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-light text-primary rounded-circle shadow-sm" style="width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center;">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($teachers)): ?>
                             <tr><td colspan="4" class="text-center py-5 text-muted"><i class="fas fa-inbox fa-3x mb-3 text-light"></i><br>No teachers found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
