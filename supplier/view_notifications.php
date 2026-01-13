<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['supplier_id'])) {
    // If not logged in, redirect to login page
    header("Location: ../auth/login.php");
    exit();
}

$supplier_id = $_SESSION['supplier_id'];

// Fetch notifications for the current supplier
$stmt = $conn->prepare("SELECT * FROM tblnotifications WHERE supplier_id = ? ORDER BY created_at DESC");
$stmt->execute([$supplier_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark notifications as read
$stmt = $conn->prepare("UPDATE tblnotifications SET status = 'read' WHERE supplier_id = ?");
$stmt->execute([$supplier_id]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>View Notifications</title>
  <link rel="stylesheet" href="../assets/css/dashboard.css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .sidebar {
        width: 250px;
        height: 100%;
        background-color: #2d6a4f;
        color: white;
        position: fixed;
        left: 0;
        top: 0;
        transition: transform 0.3s ease-in-out;
    }

    .sidebar h2 {
        padding: 20px;
        font-size: 1.5rem;
        text-align: center;
    }

    .sidebar ul {
        padding: 0;
        list-style-type: none;
    }

    .sidebar li {
        padding: 15px;
    }

    .sidebar a {
        color: white;
        text-decoration: none;
        display: block;
        font-size: 1.1rem;
    }

    .sidebar a:hover {
        background-color: #1b4332;
    }

    .sidebar.active {
        transform: translateX(0);
    }

    .main {
        margin-left: 250px;
        padding: 20px;
        transition: margin-left 0.3s ease;
    }

    .toggle-btn {
        display: none;
        font-size: 24px;
        color: white;
        cursor: pointer;
        position: absolute;
        top: 20px;
        left: 15px;
    }

    @media (max-width: 768px) {
        .toggle-btn {
            display: block;
        }

        .sidebar {
            transform: translateX(-100%);
        }

        .sidebar.active {
            transform: translateX(0);
        }

        .main {
            margin-left: 0;
        }
    }
  </style>
</head>
<body class="bg-green-50 min-h-screen">

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <h2>E-COOP</h2>
  <ul>
    <li><a href="../dashboard/supplier_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
    <li><a href="../inventory/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
    <li><a href="../supplier/view_notifications.php" class="active"><i class="fas fa-bell"></i> Notifications</a></li>
  </ul>
</div>

<!-- Main Content -->
<div class="main">
  <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow-lg">
    <h1 class="text-3xl font-bold text-green-800 mb-6">Notifications</h1>

    <?php if (empty($notifications)): ?>
      <p>No new notifications.</p>
    <?php else: ?>
      <ul class="space-y-4">
        <?php foreach ($notifications as $notification): ?>
          <li class="border-b border-gray-200 pb-4">
            <p class="text-lg text-green-800"><?= htmlspecialchars($notification['notification_message']) ?></p>
            <p class="text-sm text-gray-600"><?= htmlspecialchars($notification['created_at']) ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<!-- Toggle Sidebar Button -->
<div class="toggle-btn" onclick="toggleSidebar()">
  <i class="fas fa-bars"></i>
</div>

<script>
  // Sidebar toggle function
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
  }
</script>

</body>
</html>
