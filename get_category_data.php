<?php
include '../db_conn.php';

$sql = "SELECT CATEGORY, COUNT(*) as count 
        FROM tblInventory 
        GROUP BY CATEGORY";
$result = mysqli_query($conn, $sql);

$data = ['labels' => [], 'counts' => []];
while ($row = mysqli_fetch_assoc($result)) {
    $data['labels'][] = $row['CATEGORY'];
    $data['counts'][] = $row['count'];
}

echo json_encode($data);
?>
