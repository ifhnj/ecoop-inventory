<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'supplier') {
    header("Location: login.php");
    exit();
}
include 'includes/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <h1>All Notifications</h1>

    <table>
        <thead>
            <tr>
                <th>Notification ID</th>
                <th>Item Name</th>
                <th>Message</th>
                <th>Date Sent</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $supplier_id = $_SESSION['user_id'];
            $sql = "SELECT * FROM tbl_notification WHERE supplier_id = $supplier_id ORDER BY date_sent DESC";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $statusColor = $row['status'] === 'unread' ? 'red' : 'green';
                    echo "<tr>
                            <td>{$row['notification_id']}</td>
                            <td>{$row['item_name']}</td>
                            <td>{$row['message']}</td>
                            <td>{$row['date_sent']}</td>
                            <td style='color: $statusColor;'>{$row['status']}</td>
                            <td>
                                <form method='post' action='mark_notification.php'>
                                    <input type='hidden' name='notification_id' value='{$row['notification_id']}'>
                                    <button type='submit'>Mark as Read</button>
                                </form>
                            </td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No notifications found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<style>
.main-content {
    padding: 20px;
}
h1 {
    margin-bottom: 20px;
}
table {
    width: 100%;
    border-collapse: collapse;
    background-color: white;
    margin-top: 20px;
}
th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}
form {
    display: inline;
}
button {
    background-color: #444;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 4px;
    cursor: pointer;
}
</style>
