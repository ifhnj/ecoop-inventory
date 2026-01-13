<?php
// transactions/receipt.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify Login
session_start();
if (!isset($_SESSION['user_id'])) {
    die("Access Denied");
}

$id = $_GET['id'] ?? 0;

// Fetch Transaction Info
$stmt = $pdo->prepare("SELECT t.*, u.full_name as cashier_name FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->execute([$id]);
$trx = $stmt->fetch();

if (!$trx) die("Transaction not found.");

// Fetch Items
$stmt = $pdo->prepare("SELECT ti.*, p.name, p.sku FROM transaction_items ti JOIN products p ON ti.product_id = p.id WHERE ti.transaction_id = ?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo htmlspecialchars($trx['reference_no']); ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; background: #eee; padding: 20px; }
        .receipt {
            background: white;
            width: 300px; /* Thermal Printer Standard Width roughly */
            margin: 0 auto;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .text-center { text-align: center; }
        .header h2 { margin: 0; font-size: 1.2rem; }
        .header p { margin: 5px 0; font-size: 0.8rem; }
        
        .divider { border-top: 1px dashed #000; margin: 10px 0; }
        
        .items-table { width: 100%; font-size: 0.85rem; }
        .items-table th { text-align: left; border-bottom: 1px solid #000; }
        .items-table td { padding: 4px 0; }
        .text-right { text-align: right; }
        
        .total-section { font-weight: bold; font-size: 1rem; margin-top: 10px; }
        
        .footer { margin-top: 20px; font-size: 0.7rem; text-align: center; }
        
        .actions { margin-top: 20px; text-align: center; }
        .btn { padding: 10px 20px; text-decoration: none; border-radius: 5px; cursor: pointer; display: inline-block; margin: 5px; }
        .btn-print { background: #333; color: white; border: none; }
        .btn-back { background: #ddd; color: #333; }
        
        @media print {
            body { background: white; padding: 0; }
            .receipt { box-shadow: none; width: 100%; margin: 0; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>

<div class="receipt">
    <div class="header text-center">
        <h2>KOPERASI SMK SULTAN ABDUL JALIL</h2>
        <p>Jalan Sekolah, 86000 Kluang, Johor</p>
        <p>Tel: 07-772 3456</p>
    </div>
    
    <div class="divider"></div>
    
    <div>
        <strong>Ref:</strong> <?php echo $trx['reference_no']; ?><br>
        <strong>Date:</strong> <?php echo date('d/m/Y H:i', strtotime($trx['created_at'])); ?><br>
        <strong>Cashier:</strong> <?php echo htmlspecialchars($trx['cashier_name']); ?>
    </div>
    
    <div class="divider"></div>
    
    <table class="items-table">
        <thead>
            <tr>
                <th width="50%">Item</th>
                <th width="15%">Qty</th>
                <th width="35%" class="text-right">Amt (RM)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo $item['quantity']; ?></td>
                <td class="text-right"><?php echo number_format($item['subtotal'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="divider"></div>
    
    <div class="total-section">
        <div style="display: flex; justify-content: space-between;">
            <span>TOTAL:</span>
            <span>RM <?php echo number_format($trx['total_amount'], 2); ?></span>
        </div>
    </div>
    
    <div class="footer">
        THANK YOU FOR SHOPPING WITH US!<br>
        Please keep this receipt for proof of purchase.
    </div>
    
    <!-- Action Buttons -->
    <div class="actions">
        <button onclick="window.print()" class="btn btn-print">🖨️ Print Receipt</button>
        <a href="stock_out.php" class="btn btn-back">⬅️ New Sale</a>
    </div>
</div>

<script>
    // Optional: Auto Print on load
    // window.onload = function() { window.print(); }
</script>

</body>
</html>
