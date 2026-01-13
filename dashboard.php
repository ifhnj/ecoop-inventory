<?php
include "db.php";
session_start();

if (!isset($_SESSION['user_id'])) {
  header("Location: login.html");
  exit;
}

$query = "SELECT * FROM inventory";
$result = mysqli_query($conn, $query);
?>

<table>
  <tr><th>Item</th><th>Qty</th><th>Price</th></tr>
  <?php while($row = mysqli_fetch_assoc($result)) { ?>
  <tr>
    <td><?= $row['item_name'] ?></td>
    <td><?= $row['quantity'] ?></td>
    <td>RM <?= $row['unit_price'] ?></td>
  </tr>
  <?php } ?>
</table>
