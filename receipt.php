<?php
// receipt.php
require_once 'config/database.php';

if (!isset($_GET['id'])) {
    die("Error: No receipt ID provided.");
}

$trans_id = $_GET['id'];

try {
    // 1. Fetch Transaction Header
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name as cashier_name
        FROM transactions t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.id = ?
    ");
    $stmt->execute([$trans_id]);
    $transaction = $stmt->fetch();

    if (!$transaction) {
        die("Error: Transaction not found.");
    }

    // 2. Fetch Items
    $stmtItems = $pdo->prepare("
        SELECT ti.*, p.name as product_name, p.sku
        FROM transaction_items ti
        LEFT JOIN products p ON ti.product_id = p.id
        WHERE ti.transaction_id = ?
    ");
    $stmtItems->execute([$trans_id]);
    $items = $stmtItems->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Receipt #<?php echo $transaction['reference_no']; ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace; /* Thermal printer look */
            background: #f4f5f7;
            padding: 20px;
        }
        .receipt-container {
            background: #fff;
            width: 300px; /* Standard thermal receipt width (80mm is approx 300px safe area) */
            margin: 0 auto;
            padding: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            font-size: 14px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .header p { margin: 2px 0; font-size: 12px; color: #555; }
        
        .meta {
            margin-bottom: 15px;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
        }
        .meta div { display: flex; justify-content: space-between; margin-bottom: 3px; }
        
        .items-table {
            width: 100%;
            margin-bottom: 15px;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
        }
        .item-row { margin-bottom: 5px; }
        .item-name { display: block; font-weight: bold; }
        .item-data { display: flex; justify-content: space-between; }
        
        .totals {
            text-align: right;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .totals div { display: flex; justify-content: space-between; margin-bottom: 5px; }
        .grand-total { font-weight: bold; font-size: 16px; }
        
        .footer {
            text-align: center;
            font-size: 12px;
            margin-top: 20px;
        }
        
        .actions {
            margin-top: 20px;
            text-align: center;
        }
        .btn {
            padding: 8px 15px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            font-size: 14px;
        }
        .btn-print { background: #28a745; }
        .btn-back { background: #6c757d; }

        @media print {
            body { background: white; padding: 0; }
            .receipt-container { box-shadow: none; width: 100%; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>

<div class="receipt-container">
    <div class="header">
        <h2>E-COOP SSAJ</h2>
        <p>Koperasi SMK Sultan Abdul Jalil</p>
    </div>

    <div class="meta">
        <div><span>Date:</span> <span><?php echo date('d/m/Y h:i A', strtotime($transaction['created_at'])); ?></span></div>
        <div><span>Ref:</span> <span><?php echo htmlspecialchars($transaction['reference_no']); ?></span></div>
        <?php
            $cashier = $transaction['cashier_name'] ?? 'System';
            // Remove titles (En., Pn., Cik) case insensitive
            $cashier = preg_replace('/^(En\.|Pn\.|Cik)\s+/i', '', $cashier);
            // Remove text in brackets e.g. (Koperasi)
            $cashier = preg_replace('/\s*\(.*?\)/', '', $cashier);
        ?>
        <div><span>Cashier:</span> <span><?php echo htmlspecialchars($cashier); ?></span></div>
    </div>

    <div class="items-table">
        <?php foreach ($items as $item): ?>
        <div class="item-row">
            <span class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></span>
            <div class="item-data">
                <span><?php echo $item['quantity']; ?> x <?php echo number_format($item['unit_price'], 2); ?></span>
                <span><?php echo number_format($item['subtotal'], 2); ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="totals">
        <div class="grand-total">
            <span>TOTAL</span>
            <span>RM <?php echo number_format($transaction['total_amount'], 2); ?></span>
        </div>
        <!-- Paid Amount / Method -->
        <div>
            <span>Payment Method</span>
            <span><?php echo htmlspecialchars($transaction['payment_method']); ?></span>
        </div>
    </div>

    <div class="footer">
        <p>Thank you for supporting Koperasi!</p>
        <p>Goods sold are returnable within 3 days with receipt.</p>
    </div>

    <div class="actions">
        <button onclick="window.print()" class="btn btn-print">🖨️ Print</button>
        <a href="transactions/stock_out.php" class="btn btn-back">New Sale</a>
    </div>
</div>

<script>
    // Auto print handling?
    // window.onload = function() { window.print(); }
</script>

</body>
</html>
