<?php
// admin/notify_supplier.php
require_once __DIR__ . '/../includes/header.php';

// Allow Admin and Staff
if (!in_array($_SESSION['role'], ['admin', 'staff'])) {
    redirect('../auth/login.php');
}

$suppliers_users = $pdo->query("SELECT * FROM users WHERE role = 'supplier' ORDER BY full_name")->fetchAll();

// Initialize variables
$product = null;
$prefill_qty = 50;
$supplier_name_display = "Unknown";
$selected_supplier_user_id = "";

// Filter for Nametag Context
if (isset($_GET['context']) && $_GET['context'] == 'nametag') {
    $suppliers_users = array_filter($suppliers_users, function($u) {
        return stripos($u['full_name'], 'Tanda Nama') !== false;
    });
}


if (isset($_GET['product_id'])) {
    $pid = $_GET['product_id'];
    // Fetch Product + Linked Supplier Name
    $stmt = $pdo->prepare("SELECT p.*, s.name as supplier_name 
                           FROM products p 
                           LEFT JOIN suppliers s ON p.supplier_id = s.id 
                           WHERE p.id = ?");
    $stmt->execute([$pid]);
    $product = $stmt->fetch();

    if ($product) {
        $supplier_name_display = $product['supplier_name'] ?? 'None Linked';
        
        // Attempt to find matching Supplier User for default selection
        // Simple fuzzy search: check if user full_name contains supplier name
        if ($product['supplier_name']) {
            foreach ($suppliers_users as $su) {
                if (stripos($su['full_name'], $product['supplier_name']) !== false || 
                    stripos($product['supplier_name'], $su['full_name']) !== false) {
                    $selected_supplier_user_id = $su['id'];
                    break;
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = $_POST['supplier_id'];
    $message = $_POST['message'];
    
    // Auto-generate message if coming from the quantity form (optional override)
    if (isset($_POST['is_restock_form']) && isset($_POST['restock_qty'])) {
        $qty = $_POST['restock_qty'];
        $prod_name = $_POST['product_name'];
        // Re-construct message to be safe, or just use the textarea if user edited it.
        // But user asked to "state item, quantity".
        // Use the textarea content as final.
    }

    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$supplier_id, $message, $_SESSION['user_id']]);
    
    // Handle Nametag Context Updates
    if (isset($_POST['context']) && $_POST['context'] == 'nametag') {
        $batch_id = date('ymdHi'); // Simple numeric ID e.g. 2512281430
        $stmt_upd = $pdo->prepare("UPDATE nametag_orders SET status = 'submitted', batch_id = ?, updated_at = NOW() WHERE status = 'pending'");
        $stmt_upd->execute([$batch_id]);
        $msg_alert = "Nametag Orders Submitted & Supplier Notified!";
        $redirect = "../nametag/index.php";
    } else {
        $msg_alert = "Notification Sent!";
        $redirect = "notify_supplier.php";
    }
    
    echo "<script>alert('$msg_alert'); window.location='$redirect';</script>";
}
?>

<div class="table-container" style="max-width: 700px; margin: 30px auto;">
    
    <?php if ($product): ?>
        <!-- Specific Restock Request Mode -->
        <h2 style="border-bottom: 2px solid #ddd; padding-bottom: 10px; margin-bottom: 20px;">
            <i class="fas fa-boxes"></i> Restock Request
        </h2>

        <div style="background: #fdf2f2; padding: 15px; border-radius: 8px; border: 1px solid #f8b4b4; margin-bottom: 20px;">
            <p><strong>Item:</strong> <?php echo htmlspecialchars($product['name']); ?> (SKU: <?php echo $product['sku']; ?>)</p>
            <p><strong>Current Stock:</strong> <span style="color:red; font-weight:bold;"><?php echo $product['stock_quantity']; ?></span></p>
            <p><strong>Last Supplier:</strong> <?php echo htmlspecialchars($supplier_name_display); ?></p>
        </div>

        <form method="POST" id="restockForm">
            <input type="hidden" name="is_restock_form" value="1">
            <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['name']); ?>">

            <div class="form-group" style="display: flex; gap: 20px;">
                <div style="flex:1;">
                    <label>Request Quantity (Units)</label>
                    <input type="number" name="restock_qty" id="restock_qty" class="form-control" value="50" onchange="updateMessage()">
                </div>
                <div style="flex:2;">
                    <label>Send To (Supplier Account)</label>
                    <select name="supplier_id" class="form-control" required>
                        <option value="">-- Select Supplier --</option>
                        <option value="999">Test Supplier (Dummy)</option>
                        <?php foreach ($suppliers_users as $s): ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo $s['id'] == $selected_supplier_user_id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Message Preview</label>
                <textarea name="message" id="message_box" class="form-control" rows="4" required></textarea>
            </div>
            
            <div style="display:flex; justify-content: space-between; align-items: center;">
                <a href="../inventory/index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" onclick="return confirm('Confirm send restock request?')">Confirm & Notify</button>
            </div>
        </form>

        <script>
            function updateMessage() {
                var qty = document.getElementById('restock_qty').value;
                var prod = "<?php echo htmlspecialchars($product['name']); ?>";
                var sku = "<?php echo $product['sku']; ?>";
                var current = "<?php echo $product['stock_quantity']; ?>";
                
                var msg = "URGENT RESTOCK REQUEST\n\n";
                msg += "Item: " + prod + " (" + sku + ")\n";
                msg += "Current Stock: " + current + "\n";
                msg += "Requested Quantity: " + qty + " units\n\n"; // Removed the word 'bundles' as user schema is mostly unit based, but kept label Units
                msg += "Please arrange delivery as soon as possible.";
                
                document.getElementById('message_box').value = msg;
            }
            // Init
            updateMessage();
        </script>

    <?php else: ?>
        <!-- General Notification Mode -->
        <h2><?php echo (isset($_GET['context']) && $_GET['context'] == 'nametag') ? 'Notify Nametag Supplier' : 'Notify Supplier (General)'; ?></h2>
        <form method="POST">
            <input type="hidden" name="context" value="<?php echo htmlspecialchars($_GET['context'] ?? ''); ?>">
            <div class="form-group">
                <label>Select Supplier</label>
                <select name="supplier_id" class="form-control" required>
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers_users as $s): ?>
                        <option value="<?php echo $s['id']; ?>" <?php echo (isset($selected_supplier_user_id) && $s['id'] == $selected_supplier_user_id) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($s['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Message</label>
                <textarea name="message" class="form-control" rows="4" placeholder="e.g. Please deliver 50 units of Pen Blue by next week." required><?php echo isset($_GET['msg']) ? htmlspecialchars(urldecode($_GET['msg'])) : ''; ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width:100%">Send Notification</button>
        </form>
    <?php endif; ?>
</div>

<!-- History of Sent Notifications -->
<div class="table-container" style="max-width: 800px; margin: 30px auto;">
    <h3>Sent History</h3>
    <?php
    $context = $_GET['context'] ?? '';
    $sql = "SELECT n.*, u.full_name FROM notifications n JOIN users u ON n.user_id = u.id";
    
    // Filter if context is nametag
    if ($context === 'nametag') {
        $sql .= " WHERE n.message LIKE '%Nametag%'";
    }

    $sql .= " ORDER BY n.created_at DESC LIMIT 10";

    $history = $pdo->prepare($sql);
    $history->execute();
    $sent_msgs = $history->fetchAll();
    ?>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>To Supplier</th>
                <th>Message</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sent_msgs as $msg): ?>
            <tr>
                <td><?php echo date('d M Y H:i', strtotime($msg['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($msg['full_name']); ?></td>
                <td><small style="white-space: pre-wrap;"><?php echo htmlspecialchars($msg['message']); ?></small></td>
                <td>
                    <?php if ($msg['is_read']): ?>
                        <span class="status-badge status-in">Read</span>
                    <?php else: ?>
                        <span class="status-badge" style="background:#eee; color:#666;">Unread</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
