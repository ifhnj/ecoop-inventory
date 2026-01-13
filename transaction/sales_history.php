<?php
include '../includes/db.php';

// Ambil semua transaksi
$stmt = $conn->query("
  SELECT t.transaction_id, t.transaction_date, u.username
  FROM transactions t
  LEFT JOIN users u ON t.user_id = u.user_id
  ORDER BY t.transaction_date DESC
");
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
  <title>Sales History</title>
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
    .transaction-box {
      border: 1px solid #ccc;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 20px;
      background: #fff;
    }

    .transaction-box h4 {
      margin: 0 0 10px 0;
      color: #2d6a4f;
    }

    .transaction-items table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }

    .transaction-items th, .transaction-items td {
      border: 1px solid #ddd;
      padding: 8px;
      text-align: left;
    }

    .total {
      font-weight: bold;
      text-align: right;
      margin-top: 10px;
      color: #1b4332;
    }

    .search-bar {
      margin-bottom: 20px;
    }

    .search-bar input {
      width: 300px;
      padding: 8px;
      font-size: 14px;
      border-radius: 6px;
      border: 1px solid #ccc;
    }
  </style>
</head>
<body>

<div class="main">
  <h2>Sales History</h2>

  <div class="search-bar">
    <input type="text" id="searchInput" placeholder="Search by item / user / date...">
  </div>

  <div id="historyContainer">
    <?php foreach ($transactions as $trx): ?>
      <div class="transaction-box">
        <h4>Transaction #<?= $trx['transaction_id'] ?> | <?= $trx['transaction_date'] ?> | By <?= htmlspecialchars($trx['username']) ?></h4>

        <div class="transaction-items">
          <table>
            <thead>
              <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Unit Price (RM)</th>
                <th>Total (RM)</th>
              </tr>
            </thead>
            <tbody>
              <?php
                $stmt2 = $conn->prepare("
                  SELECT i.item_name, ti.quantity, ti.unit_price 
                  FROM transaction_items ti
                  JOIN items i ON ti.item_id = i.item_id
                  WHERE ti.transaction_id = ?
                ");
                $stmt2->execute([$trx['transaction_id']]);
                $items = $stmt2->fetchAll(PDO::FETCH_ASSOC);

                $total = 0;
                foreach ($items as $item):
                  $subtotal = $item['quantity'] * $item['unit_price'];
                  $total += $subtotal;
              ?>
              <tr>
                <td><?= htmlspecialchars($item['item_name']) ?></td>
                <td><?= $item['quantity'] ?></td>
                <td><?= number_format($item['unit_price'], 2) ?></td>
                <td><?= number_format($subtotal, 2) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div class="total">Total: RM <?= number_format($total, 2) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
  $('#searchInput').on('keyup', function () {
    const keyword = $(this).val().toLowerCase();
    $('.transaction-box').each(function () {
      const boxText = $(this).text().toLowerCase();
      $(this).toggle(boxText.indexOf(keyword) > -1);
    });
  });
</script>

</body>
</html>
