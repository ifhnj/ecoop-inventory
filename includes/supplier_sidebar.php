<?php if ($_SESSION['role'] === 'supplier'): ?>
<ul>
    <li><a href="supplier_dashboard.php">Dashboard</a></li>
    <li><a href="view_notifications.php">View All Notifications</a></li>
</ul>
<?php endif; ?>
