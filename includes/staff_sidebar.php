<!-- inside sidebar.php -->
<?php if ($_SESSION['role'] === 'staff'): ?>
    <ul>
        <li><a href="staff_dashboard.php">Dashboard</a></li>
        <li><a href="inventory.php">Inventory</a></li>
        <li><a href="record_transaction.php">Record Sale</a></li>
        <li><a href="alerts.php">Alerts</a></li>
    </ul>
<?php endif; ?>
