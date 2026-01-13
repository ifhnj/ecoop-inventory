<?php
include '../db_conn.php';

$sql = "SELECT MONTHNAME(SALE_DATE) as month, SUM(QUANTITY_SOLD) as total 
        FROM tblSale 
        GROUP BY MONTH(SALE_DATE) 
        ORDER BY MONTH(SALE_DATE)";
$result = mysqli_query($conn, $sql);

$data = ['labels' => [], 'totals' => []];
while ($row = mysqli_fetch_assoc($result)) {
    $data['labels'][] = $row['month'];
    $data['totals'][] = $row['total'];
}

echo json_encode($data);
?>