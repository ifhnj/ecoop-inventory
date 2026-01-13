<?php
// supplier/view_order.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Helper redirect if not defined elsewhere
if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: $url");
        exit();
    }
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'supplier') {
    redirect('../dashboard/index.php');
}

$user_id = $_SESSION['user_id'];
$order_ref = $_GET['ref'] ?? '';

if (!$order_ref) {
    die("Invalid Order Reference");
}

// 1. Fetch Order Logic (Secure by Supplier ID)
// Get Supplier ID for current user
$suppStmt = $pdo->prepare("SELECT id FROM suppliers WHERE user_id = ?");
$suppStmt->execute([$user_id]);
$supplier_id = $suppStmt->fetchColumn();

if (!$supplier_id) die("No linked supplier profile.");

$stmt = $pdo->prepare("SELECT * FROM transactions WHERE reference_no = ? AND supplier_id = ?");
$stmt->execute([$order_ref, $supplier_id]);
$order = $stmt->fetch();

if (!$order) {
    die("Order not found or access denied.");
}

// 2. Handle POST Logic (Before Output)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = strtolower(trim($order['status'] ?? '')); 
    $new_status = strtolower(trim($_POST['status']));
    $type = $order['type'];
    $valid_flow = false;
    
    // -- LOGIC FOR RETURNS (return_out) --
    if ($type === 'return_out') {
        // Pending -> Processing (Accepted)
        if ($current == 'pending' && $new_status == 'processing') $valid_flow = true;
        // Pending -> Cancelled (Rejected)
        if ($current == 'pending' && $new_status == 'cancelled') $valid_flow = true;
        
        // Processing -> Completed (Picked Up / Returned)
        if ($current == 'processing' && $new_status == 'completed') $valid_flow = true;
        
        // Block 'shipped' or other statuses for returns
        if (in_array($new_status, ['shipped', 'out_for_delivery'])) $valid_flow = false;
    } 
    // -- LOGIC FOR POs (in) --
    else {
        $ds = $order['delivery_status'];
        
        // 1. Pending -> Processing (Accept) OR Cancelled (Reject)
        if ($ds == 'pending' && in_array($new_status, ['processing', 'cancelled'])) $valid_flow = true;
        
        // 2. Processing -> To Ship
        if ($ds == 'processing' && $new_status == 'to_ship') $valid_flow = true;

        // 3. To Ship -> Out for Delivery
        if ($ds == 'to_ship' && $new_status == 'out_for_delivery') $valid_flow = true;

        // 4. Out for Delivery -> Arrived
        if ($ds == 'out_for_delivery' && $new_status == 'arrived') $valid_flow = true;
    }

    if ($valid_flow) {
        $target_del = $new_status;
        $target_main = $order['status'];

        // Map statuses
        if ($type === 'in') {
            if ($new_status == 'processing') $target_main = 'processing';
            if ($new_status == 'cancelled') $target_main = 'cancelled';
            // Intermediate shipping steps keep main status as 'processing'
            if (in_array($new_status, ['to_ship', 'out_for_delivery', 'arrived'])) {
                $target_main = 'processing';
            }
        } else {
             // Return logic
             if ($new_status == 'completed') $target_del = 'delivered'; // Return finished
             $target_main = $new_status;
        }

        $upd = $pdo->prepare("UPDATE transactions SET status = ?, delivery_status = ? WHERE id = ?");
        $upd->execute([$target_main, $target_del, $order['id']]);
        
        // Refresh
        header("Location: view_order.php?ref=" . $order['reference_no']);
        exit;
    } else {
        $error = "Invalid status transition from '$current' to '$new_status'.";
    }
}


// 3. Output Starts Here
require_once __DIR__ . '/../includes/header.php';

// 4. Refetch Items for Display
$stmt_items = $pdo->prepare("
    SELECT ti.*, p.name as product_name, p.sku 
    FROM transaction_items ti 
    JOIN products p ON ti.product_id = p.id 
    WHERE ti.transaction_id = ?
");
$stmt_items->execute([$order['id']]);
$items = $stmt_items->fetchAll();

if (isset($_GET['error'])) {
    echo "<script>alert('" . htmlspecialchars($_GET['error']) . "');</script>";
}
?>

<div class="header-title" style="padding: 0 30px; display: flex; align-items: center; gap: 15px;">
    <a href="orders.php" class="btn btn-outline-secondary" style="border-radius: 50%; width: 40px; height: 40px; padding: 0; display: flex; align-items: center; justify-content: center;"><i class="fas fa-arrow-left"></i></a>
    <div>
        <h2>Order #<?php echo htmlspecialchars($order['reference_no']); ?> <small style="font-size:12px; color:#999;">(<?php echo ($order['type'] == 'in') ? 'Purchase Order' : 'Return Request'; ?>)</small></h2>
        <span class="badge" style="font-size: 0.9rem; padding: 5px 12px; 
            background: <?php 
                echo match($order['delivery_status']) {
                    'pending' => '#f59e0b',
                    'processing' => '#3b82f6',
                    'to_ship' => '#0ea5e9',
                    'shipped' => '#8b5cf6',
                    'out_for_delivery' => '#f59e0b',
                    'arrived' => '#10b981',
                    'delivered','completed' => '#10b981',
                    'cancelled' => '#ef4444',
                    default => '#6b7280'
                };
            ?>; color: white;">
            <?php 
                $d_label = strtoupper($order['delivery_status']);
                if ($order['type'] === 'return_out') {
                    if ($order['delivery_status'] == 'processing') $d_label = 'ACCEPTED (TO PICKUP)';
                    if (in_array($order['delivery_status'], ['completed', 'delivered'])) $d_label = 'RETURNED';
                }
                echo str_replace('_', ' ', $d_label); 
            ?>
        </span>
    </div>
</div>

<div class="content-container" style="padding: 20px 30px; max-width: 1000px;">
    
    <!-- Action Banner -->
    <?php if ($order['delivery_status'] !== 'cancelled' && $order['delivery_status'] !== 'delivered'): ?>
    <div class="card" style="margin-bottom: 20px; border-left: 5px solid #3b82f6;">
        <h4 style="margin-top:0;"><i class="fas fa-truck-loading"></i> Order Actions & Delivery Management</h4>
        <div style="display: flex; gap: 10px; align-items: center;">
            <?php 
            $ds = $order['delivery_status'];
            $btn_style = "border:none; padding:10px 20px; border-radius:5px; color:white; font-weight:bold; cursor:pointer;";
            ?>
            <form method="POST">
                
                <!-- PENDING: Accept / Reject -->
                <?php if ($ds == 'pending'): ?>
                    <button type="submit" name="status" value="processing" style="<?php echo $btn_style; ?> background: #10b981;">
                        <i class="fas fa-check"></i> Accept Order
                    </button>
                    <button type="submit" name="status" value="cancelled" style="<?php echo $btn_style; ?> background: #ef4444;" onclick="return confirm('Reject this order?');">
                        <i class="fas fa-times"></i> Reject
                    </button>
                
                <!-- PROCESSING: Ready to Ship -->
                <?php elseif ($ds == 'processing'): ?>
                    <button type="submit" name="status" value="to_ship" style="<?php echo $btn_style; ?> background: #3b82f6;">
                        <i class="fas fa-box"></i> Ready to Ship
                    </button>
                
                <!-- TO SHIP: Start Delivery -->
                <?php elseif ($ds == 'to_ship'): ?>
                    <button type="submit" name="status" value="out_for_delivery" style="<?php echo $btn_style; ?> background: #f59e0b;">
                        <i class="fas fa-truck"></i> Ship Out (Start Delivery)
                    </button>

                <!-- OUT FOR DELIVERY: Arrived -->
                <?php elseif ($ds == 'out_for_delivery'): ?>
                    <button type="submit" name="status" value="arrived" style="<?php echo $btn_style; ?> background: #10b981;">
                        <i class="fas fa-map-marker-alt"></i> Arrived at Destination
                    </button>

                <!-- ARRIVED: Waiting -->
                <?php elseif ($ds == 'arrived'): ?>
                    <div style="background: #ecfdf5; color: #047857; padding: 10px 20px; border-radius: 5px; border: 1px solid #a7f3d0;">
                        <i class="fas fa-clock"></i> <strong>Arrived.</strong> Waiting for Staff Verification.
                    </div>
                
                <?php endif; ?>

            </form>
        </div>
    </div>
    <?php elseif ($order['delivery_status'] == 'delivered'): ?>
        <div class="alert alert-success">
            <h4 style="margin-top:0;"><i class="fas fa-check-circle"></i> Service Completed</h4>
            <p>You have successfully delivered this order. Please wait for the Staff to proceed with the manual payment.</p>
        </div>
    <?php endif; ?>

    <!-- Order Info Grid -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
        
        <!-- Left: Items -->
        <div class="card">
            <h3>Items Requested</h3>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th style="text-align:center;">Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($item['sku']); ?></td>
                            <td style="text-align:center; font-size: 1.1rem; font-weight: bold;"><?php echo $item['quantity']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3">No items found for this order.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Right: Payment & Info -->
        <div class="card" style="height: fit-content;">
            <h3>Payment Details</h3>
            
            <div style="text-align: center; margin-bottom: 20px; border-bottom: 1px dashed #e5e7eb; padding-bottom: 15px;">
                <p style="color: #6b7280; font-size: 0.9rem; margin:0;">Total Amount</p>
                <h1 style="margin: 5px 0 0 0; color: #111827; font-size: 2rem;">RM <?php echo number_format($order['total_amount'], 2); ?></h1>
            </div>

            <p style="color: #6b7280; font-size: 0.9rem;">Method chosen by Staff:</p>
            <div style="background: #f3f4f6; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px;">
                <h2 style="margin:0; color: #1f2937;"><?php echo htmlspecialchars($order['payment_method'] ?? 'Cash'); ?></h2>
                <small>Manual Payment</small>
            </div>
            
            <div style="border-top: 1px solid #e5e7eb; padding-top: 15px;">
                <p style="color: #6b7280; font-size: 0.9rem; margin-bottom:5px;">Order Date</p>
                <strong><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></strong>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
