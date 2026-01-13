<?php
// transactions/receive_stock.php
require_once __DIR__ . '/../includes/header.php';

if (!isset($_GET['id'])) {
    redirect('orders.php');
}

$order_id = $_GET['id'];
$order = $pdo->prepare("
    SELECT t.*, u.full_name, s.name as supplier_name 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN suppliers s ON t.supplier_id = s.id
    WHERE t.id = ?");
$order->execute([$order_id]);
$txn = $order->fetch();

if (!$txn || $txn['status'] == 'completed') {
    echo "<script>alert('Invalid or completed order.'); window.location='orders.php';</script>";
    exit;
}

// Get Items (Use LEFT JOIN to show items even if product was deleted)
$stmt = $pdo->prepare("SELECT ti.*, p.name, p.sku, p.stock_quantity as current_stock FROM transaction_items ti LEFT JOIN products p ON ti.product_id = p.id WHERE ti.transaction_id = ?");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

// Handle Confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        $received_items = $_POST['items']; // Array [id => qty]
        $arrival_date = $_POST['arrival_date'];
        
        $grand_total_accepted = 0;
        $return_data = []; // Store items to return
        $has_returns = false;

        foreach ($received_items as $item_id => $qty_received) {
            $qty_keep = (int)$qty_received;
            $qty_return = (int)($_POST['returns'][$item_id] ?? 0);
            
            // Get original item details
            $orig = $pdo->prepare("SELECT * FROM transaction_items WHERE id = ?");
            $orig->execute([$item_id]);
            $o_item = $orig->fetch();

            // 1. Process ACCEPTED Quantity
            // Update the PO Item to equal ONLY what we kept.
            $upd_item = $pdo->prepare("UPDATE transaction_items SET quantity = ?, subtotal = ? * unit_price WHERE id = ?");
            $upd_item->execute([$qty_keep, $qty_keep, $item_id]);
            
            // Add ACCEPTED to Inventory
            if ($qty_keep > 0) {
                $upd_stock = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ?, price_cost = ? WHERE id = ?");
                $upd_stock->execute([$qty_keep, $o_item['unit_price'], $o_item['product_id']]);
                $grand_total_accepted += ($qty_keep * $o_item['unit_price']);
            }

            // 2. Collate RETURN Quantity
            if ($qty_return > 0) {
                $has_returns = true;
                $return_data[] = [
                    'product_id' => $o_item['product_id'],
                    'qty' => $qty_return,
                    'price' => $o_item['unit_price']
                ];
            }
        }

        // 3. Create Return Transaction (If any)
        if ($has_returns) {
            $ret_ref = 'RET-' . strtoupper(uniqid());
            $ret_note = $_POST['return_note'] ?: 'Rejected during arrival';
            
            // Insert Return Transaction
            $ins_ret = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, status, delivery_status, notes, total_amount, created_at) VALUES ('return_out', ?, ?, ?, 'pending', 'pending', ?, 0, NOW())");
            $ins_ret->execute([$ret_ref, $_SESSION['user_id'], $txn['supplier_id'], $ret_note]);
            $ret_id = $pdo->lastInsertId();

            $total_ret_amt = 0;
            foreach ($return_data as $rd) {
                $sub = $rd['qty'] * $rd['price'];
                $total_ret_amt += $sub;
                $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$ret_id, $rd['product_id'], $rd['qty'], $rd['price'], $sub]);
            }
            // Update return total
            $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?")->execute([$total_ret_amt, $ret_id]);
        }

        // Update Original Transaction
        $received_by = $_POST['received_by'] ?? 'Staff';
        $upd_tx = $pdo->prepare("UPDATE transactions SET status = 'completed', delivery_status = 'delivered', created_at = ?, total_amount = ?, received_by = ? WHERE id = ?");
        
        $received_timestamp = date('Y-m-d H:i:s', strtotime($arrival_date . ' ' . date('H:i:s')));
        $upd_tx->execute([$received_timestamp, $grand_total_accepted, $received_by, $order_id]);

        $pdo->commit();
        echo "<script>alert('Stock Updated! Order Completed.'); window.location='orders.php';</script>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
}
?>

<div class="table-container" style="max-width: 800px; margin: 30px auto;">
    <h2>Verify Arrival (Order #<?php echo $txn['id']; ?>)</h2>
    <p><strong>Supplier:</strong> <?php echo htmlspecialchars($txn['supplier_name'] ?? 'Unknown'); ?></p>
    <p><strong>Ref:</strong> <?php echo htmlspecialchars($txn['reference_no']); ?></p>

    <form method="POST">
        <div class="form-group">
            <label>Date Received</label>
            <input type="date" name="arrival_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        </div>

        <div class="form-group">
            <label>Received By (Staff Name / Position)</label>
            <input type="text" name="received_by" class="form-control" placeholder="e.g. Cikgu Ahmad / Staff Koperasi" required>
        </div>

        <div class="form-group">
            <label class="text-danger">Return/Reject Reason (If applicable)</label>
            <input type="text" name="return_note" class="form-control" placeholder="e.g. Broken items, Wrong Product (Leave empty if all accepted)">
        </div>

        <table class="table table-bordered table-hover">
            <thead class="thead-light">
                <tr>
                    <th style="width: 35%;">Product Details</th>
                    <th class="text-center">Current Stock</th>
                    <th class="text-right">Unit Cost (RM)</th>
                    <th class="text-center">Ordered</th>
                    <th class="text-center" style="width: 120px; background: #e8f5e9;">Confirm (Keep)</th>
                    <th class="text-center" style="width: 120px; background: #fee2e2;">Return / Reject</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $grand_total = 0;
                if (count($items) > 0):
                    foreach ($items as $item): 
                        $subtotal = $item['quantity'] * $item['unit_price'];
                        $grand_total += $subtotal;
                ?>
                <tr>
                    <td>
                        <?php 
                        if ($item['name']) {
                            echo "<strong>" . htmlspecialchars($item['name']) . "</strong>";
                            if ($item['sku']) echo "<br><small class='text-muted'>SKU: " . htmlspecialchars($item['sku']) . "</small>";
                        } else {
                            echo "<span class='text-danger'>Deleted Product (ID: " . $item['product_id'] . ")</span>";
                        }
                        ?>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-secondary"><?php echo $item['current_stock'] ?? '0'; ?></span>
                    </td>
                    <td class="text-right"><?php echo number_format($item['unit_price'], 2); ?></td>
                    <td class="text-center" style="font-weight: bold;"><?php echo $item['quantity']; ?></td>
                    <!-- Confirm (Keep) -->
                    <td style="background: #e8f5e9;">
                        <input type="number" name="items[<?php echo $item['id']; ?>]" class="form-control text-center font-weight-bold" value="<?php echo $item['quantity']; ?>" min="0" required>
                    </td>
                    <!-- Return (Reject) -->
                    <td style="background: #fee2e2;">
                        <input type="number" name="returns[<?php echo $item['id']; ?>]" class="form-control text-center text-danger" value="0" min="0">
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr style="background-color: #f8f9fa; border-top: 2px solid #dee2e6;">
                    <td colspan="4" class="text-right"><strong>TOTAL VALUE:</strong></td>
                    <td class="text-right"><strong style="font-size: 1.1em; color: #0B6623;">RM <?php echo number_format($grand_total, 2); ?></strong></td>
                    <td></td>
                </tr>
                <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">No items found in this order.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top: 20px;">Confirm & Add to Inventory</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
