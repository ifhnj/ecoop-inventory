<?php
include 'includes/db.php'; // Sesuaikan path kalau perlu

$stmt = $conn->prepare("SELECT * FROM tblInventory");
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($data as $row) {
    echo $row['ITEM_NAME'] . "<br>";
}
?>
