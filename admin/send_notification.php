<?php
session_start();
include '../includes/db.php';

// Fetch suppliers for dropdown
$stmt = $conn->query("SELECT supplier_id, company_name FROM tblsupplier ORDER BY company_name ASC");
$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $supplier_id = $_POST['supplier_id'];
    $notification_message = $_POST['notification_message'];

    // Insert the notification into the database
    $stmt = $conn->prepare("INSERT INTO tblnotifications (supplier_id, notification_message) VALUES (?, ?)");
    $stmt->execute([$supplier_id, $notification_message]);

    $_SESSION['success'] = "Notification sent successfully!";
    header('Location: send_notification.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Send Notification</title>
  <link rel="stylesheet" href="../assets/css/dashboard.css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    <li><a href="../dashboard/admin_dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
    <li><a href="../inventory/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
    <li><a href="../supplier/supplier.php"><i class="fas fa-users"></i> Suppliers</a></li>
    <li><a href="..admin/send_notification.php" class="active"><i class="fas fa-bell"></i> Send Notification</a></li>
  </ul>
</div>

<!-- Main Content -->
<div class="main">
  <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow-lg">
    <h1 class="text-3xl font-bold text-green-800 mb-6">Send Notification</h1>

    <?php if (isset($_SESSION['success'])): ?>
      <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($_SESSION['success']) ?></div>
      <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <form method="POST" action="send_notification.php" class="space-y-6">
      <div>
        <label for="supplier_id" class="block font-semibold mb-1 text-green-700">Select Supplier</label>
        <select name="supplier_id" id="supplier_id" class="border border-gray-300 rounded px-3 py-2 w-full" required>
          <option value="">-- Select Supplier --</option>
          <?php foreach ($suppliers as $supplier): ?>
            <option value="<?= $supplier['supplier_id'] ?>"><?= $supplier['company_name'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label for="message" class="block font-semibold mb-1 text-green-700">Notification Message</label>
        <textarea name="message" id="message" rows="4" class="border border-gray-300 rounded px-3 py-2 w-full" required></textarea>
      </div>

      <button type="submit" class="bg-green-700 hover:bg-green-800 text-white px-5 py-2 rounded font-semibold">
        <i class="fas fa-paper-plane"></i> Send Notification
      </button>
    </form>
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
