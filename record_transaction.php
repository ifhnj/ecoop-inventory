<?php include('db_connect.php'); ?>
<!DOCTYPE html>
<html>
<head>
    <title>Record Transaction</title>
    <style>
        body {
            font-family: Arial;
            background-color: #f8f9f4;
            padding: 30px;
        }
        .container {
            background-color: #ffffff;
            padding: 25px;
            border-radius: 12px;
            max-width: 500px;
            margin: auto;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #2d4739;
            text-align: center;
        }
        label {
            font-weight: bold;
        }
        select, input[type=number] {
            width: 100%;
            padding: 8px;
            margin-bottom: 12px;
        }
        .btn {
            background-color: #4caf50;
            color: white;
            padding: 10px;
            width: 100%;
            border: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .message {
            margin-top: 15px;
            padding: 10px;
            text-align: center;
            border-radius: 5px;
        }
        .success {
            background-color: #e7f5e1;
            color: #2d7a32;
        }
        .error {
            background-color: #fdecea;
            color: #d12020;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Record New Transaction</h2>
    <form action="process_transaction.php" method="POST">
        <label for="item_id">Select Item:</label>
        <select name="item_id" id="item_id" required onchange="updatePrice()">
            <option value="">-- Select Item --</option>
            <?php
            $items = $conn->query("SELECT ITEM_ID, ITEM_NAME, UNIT_PRICE, QUANTITY FROM tblInventory");
            while ($row = $items->fetch_assoc()) {
                echo "<option value='{$row['ITEM_ID']}' data-price='{$row['UNIT_PRICE']}' data-stock='{$row['QUANTITY']}'>{$row['ITEM_NAME']}</option>";
            }
            ?>
        </select>

        <label for="unit_price">Unit Price (RM):</label>
        <input type="text" id="unit_price" disabled>

        <label for="quantity">Quantity Sold:</label>
        <input type="number" name="quantity" id="quantity" required min="1">

        <button type="submit" class="btn">Submit Transaction</button>

        <?php
        if (isset($_GET['status'])) {
            if ($_GET['status'] == "success") {
                echo "<div class='message success'>Transaction recorded successfully.</div>";
            } else if ($_GET['status'] == "error") {
                echo "<div class='message error'>Error: Insufficient stock or database error.</div>";
            }
        }
        ?>
    </form>
</div>

<script>
    const itemSelect = document.getElementById('item_id');
    const priceInput = document.getElementById('unit_price');

    function updatePrice() {
        const selected = itemSelect.options[itemSelect.selectedIndex];
        const price = selected.getAttribute('data-price');
        priceInput.value = price ? parseFloat(price).toFixed(2) : '';
    }
</script>
</body>
</html>
