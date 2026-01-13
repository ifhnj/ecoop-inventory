<?php
// photostat/view_room.php
require_once __DIR__ . '/../includes/header.php';

$room = $_GET['room'] ?? 'Bilik Guru 1';

// Get Teachers in this room with their total UNPAID debt
$stmt = $pdo->prepare("
    SELECT t.id, t.name, 
    (SELECT SUM(amount) FROM photostat_debts WHERE teacher_id = t.id AND is_paid = 0) as total_debt
    FROM teachers t 
    WHERE t.room_name = ?
    ORDER BY t.name
");
$stmt->execute([$room]);
$teachers = $stmt->fetchAll();
?>

<div class="header-title" style="padding: 0 30px;">
    <h2><?php echo htmlspecialchars($room); ?> - Debt List</h2>
    <a href="index.php" class="btn btn-secondary">Back</a>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Teacher Name</th>
                <th>Total Unpaid Debt</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($teachers) > 0): ?>
                <?php foreach ($teachers as $t): ?>
                <tr>
                    <td><?php echo htmlspecialchars($t['name']); ?></td>
                    <td style="font-weight: bold; color: <?php echo $t['total_debt'] > 0 ? 'red' : 'green'; ?>">
                        RM <?php echo number_format($t['total_debt'], 2); ?>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick="toggleDetails(<?php echo $t['id']; ?>)">View History</button>
                    </td>
                </tr>
                <!-- Hidden Details Row -->
                <tr id="details-<?php echo $t['id']; ?>" style="display:none; background: #f9f9f9;">
                    <td colspan="3">
                        <?php 
                        // Fetch Details for this teacher
                        $details = $pdo->prepare("SELECT * FROM photostat_debts WHERE teacher_id = ? ORDER BY created_at DESC");
                        $details->execute([$t['id']]);
                        $history = $details->fetchAll();
                        ?>
                        <?php if (count($history) > 0): ?>
                        <table style="width: 100%; font-size: 0.9rem;">
                            <tr style="background: #eee;"><th>Date</th><th>Desc</th><th>Amount</th><th>Status</th><th>Action</th></tr>
                            <?php foreach ($history as $h): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($h['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($h['description']); ?></td>
                                <td><?php echo $h['amount']; ?></td>
                                <td><?php echo $h['is_paid'] ? 'Paid' : 'Unpaid'; ?></td>
                                <td>
                                    <?php if(!$h['is_paid']): ?>
                                    <a href="pay_debt.php?id=<?php echo $h['id']; ?>" class="btn btn-sm btn-primary">Pay</a>
                                    <?php if($role == 'admin'): ?>
                                        <a href="delete_debt.php?id=<?php echo $h['id']; ?>&room=<?php echo urlencode($room); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this record?')">Del</a>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                        <?php else: ?>
                            <p style="padding:10px; font-style:italic; color:#666;">No un-paid or history records found.</p>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" style="text-align:center; padding: 20px;">
                        <p>No teachers found in <?php echo htmlspecialchars($room); ?>.</p>
                        <a href="manage_teachers.php" class="btn btn-primary">Add Teachers Now</a>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function toggleDetails(id) {
    const row = document.getElementById('details-' + id);
    if (row.style.display === 'none') row.style.display = 'table-row';
    else row.style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
