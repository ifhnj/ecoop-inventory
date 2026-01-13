<?php
include 'db.php';

if (isset($_GET['id'])) {
    $item_id = $_GET['id'];
    $sql = "DELETE FROM tbl_inventory WHERE ITEM_ID = '$item_id'";

    if (mysqli_query($conn, $sql)) {
        header("Location: inventory.php?deleted=1");
    } else {
        echo "Delete error: " . mysqli_error($conn);
    }
} else {
    header("Location: inventory.php");
}
?>
