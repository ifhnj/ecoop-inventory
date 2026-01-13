<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();
$products = $pdo->query("SELECT * FROM products ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = $_POST['supplier_id']; 
    $reference = $_POST['reference']; // Invoice No
    $notes = $_POST['notes'];
    $payment_method = $_POST['payment_method'];
    $delivery_status = 'pending'; // Always pending for new PO
    $status = 'pending'; // Default to pending order
    $items = $_POST['items']; // Array of [product_id, qty, cost]

    try {
        $pdo->beginTransaction();

        // 1. Create Transaction (Pending Order)
        $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, supplier_id, notes, total_amount, status, delivery_status, payment_method) VALUES ('in', ?, ?, ?, ?, 0, ?, ?, ?)");
        $stmt->execute([$reference, $_SESSION['user_id'], $supplier_id, $notes, $status, $delivery_status, $payment_method]);
        $transaction_id = $pdo->lastInsertId();

        $total_amount = 0;

        foreach ($items as $item) {
            $pid = $item['product_id'];
            $qty = (int)$item['qty'];
            $cost = (float)$item['cost'];
            $subtotal = $qty * $cost;
            $total_amount += $subtotal;

            // 2. Insert Transaction Items
            $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$transaction_id, $pid, $qty, $cost, $subtotal]);

            // NOTE: We DO NOT update stock here yet because status is 'pending'.
            // Stock will be updated in 'receive_stock.php' when status becomes 'completed'.
        }

        // Update Total
        $stmt = $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?");
        $stmt->execute([$total_amount, $transaction_id]);

        // 3. Send Notification to Supplier User
        // Find the user account linked to this supplier
        // Based on sync logic: user.full_name = supplier.name (approx)
        $supp_stmt = $pdo->prepare("SELECT name FROM suppliers WHERE id = ?");
        $supp_stmt->execute([$supplier_id]);
        $supp_name = $supp_stmt->fetchColumn();

            if ($supp_name) {
            // Find user id AND email
            $user_stmt = $pdo->prepare("SELECT id, email FROM users WHERE full_name = ? AND role='supplier'");
            $user_stmt->execute([$supp_name]);
            $supplier_user = $user_stmt->fetch();

            if ($supplier_user) {
                // 1. Internal Notification
                $msg = "New Purchase Order Received: $reference. Please review and process.";
                $notif = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read, created_by, created_at) VALUES (?, ?, 0, ?, NOW())");
                $notif->execute([$supplier_user['id'], $msg, $_SESSION['user_id']]);

                // 2. Email Notification
                if (!empty($supplier_user['email'])) {
                    $to = $supplier_user['email'];
                    $subject = "New PO Order: $reference - E-COOP";
                    
                    // Calculate Link
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                    $host = $_SERVER['HTTP_HOST'];
                    $base_path = ($host == 'localhost') ? '/ecoop-inventory' : '';
                    $link = "$protocol://$host$base_path/supplier/view_order.php?ref=$reference";

                    // Simple HTML Template
                    $message_body = "
                    <html>
                    <body style='font-family: Arial, sans-serif;'>
                        <h2 style='color: #059669;'>New Purchase Order Received</h2>
                        <p>Hello <strong>$supp_name</strong>,</p>
                        <p>You have received a new Purchase Order from E-COOP.</p>
                        
                        <div style='background: #f3f4f6; padding: 15px; border-radius: 5px; margin: 15px 0;'>
                            <p><strong>Ref No:</strong> $reference</p>
                            <p><strong>Total Amount:</strong> RM " . number_format($total_amount, 2) . "</p>
                            <p><strong>Status:</strong> Pending Acceptance</p>
                        </div>

                        <p>Please login to the Supplier Portal to accept and process this order.</p>
                        <p><a href='$link' style='background: #059669; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Order</a></p>
                        <br>
                        <small>E-COOP Inventory System</small>
                    </body>
                    </html>
                    ";

                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                    $headers .= 'From: <no-reply@ecoop.com>' . "\r\n";

                    // Fire and forget (suppress error to not stop workflow)
                    @mail($to, $subject, $message_body, $headers);
                }
            }
        }

        $pdo->commit();
        echo "<script>alert('Purchase Order Recorded! Go to Order Management to receive stock.'); window.location='orders.php';</script>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
}
?>

<div class="table-container" style="max-width: 900px; margin: 30px auto;">
    <h2>Create Purchase Order (To Supplier)</h2>
    <p class="text-muted" style="margin-bottom: 20px;">Use this form to order stock from registered suppliers.</p>
    
    <style>
        .search-container { position: relative; }
        .search-results {
            /* Position handled by JS to escape clipping */
            background: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            max-height: 250px;
            overflow-y: auto;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            display: none;
        }
        .search-item {
            padding: 10px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f3f4f6;
            transition: background 0.2s;
        }
        .search-item:last-child { border-bottom: none; }
        .search-item:hover { background-color: #f3f4f6; color: #0B6623; }
        .search-item .sku { font-size: 0.85em; color: #6b7280; font-weight: 500; }
        .search-item .name { font-weight: 600; }
        .search-item .stock { font-size: 0.85em; color: #ef4444; float: right; }
    </style>

    <form method="POST" id="stockInForm">
        <div style="display: flex; gap: 20px;">
            <div class="form-group" style="flex: 1;">
                <label>Supplier</label>
                <select name="supplier_id" class="form-control" required>
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>PO Number</label>
                <input type="text" name="reference" class="form-control" value="<?php echo 'PO-' . date('Ymd') . '-' . rand(100,999); ?>" readonly style="background-color: #f3f4f6; color: #6b7280; border: 1px solid #d1d5db; cursor: not-allowed;">
                <small class="text-muted">Auto-generated by System</small>
            </div>
        </div>

        <div class="form-group">
            <label>Payment Method (Proposed)</label>
            <select name="payment_method" class="form-control">
                <option value="Cash">Cash</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Cheque">Cheque</option>
                <option value="Credit">Credit Terms</option>
            </select>
        </div>

        <!-- Hidden Delivery Status (Always Pending) -->
        <input type="hidden" name="delivery_status" value="pending">

        <div class="form-group">
            <label>Notes</label>
            <textarea name="notes" class="form-control" rows="2" placeholder="Example: Urgent delivery, please separate packaging..."></textarea>
        </div>

        <h4>Items to Order</h4>
        <table id="itemsTable">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Current Stock</th>
                    <th>Quantity Order</th>
                    <th>Est. Unit Cost</th>
                    <th>Est. Subtotal</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="itemsBody">
                <!-- Rows will be added here via JS -->
            </tbody>
        </table>
        
        <button type="button" class="btn btn-sm btn-secondary" onclick="addRow()" style="margin-top: 10px;">+ Add Item</button>

        <div style="margin-top: 30px; text-align: right;">
            <h3>Est. Total: <span id="grandTotal">RM 0.00</span></h3>
            <button type="submit" class="btn btn-primary btn-lg" style="margin-top: 10px;"><i class="fas fa-paper-plane"></i> Submit Purchase Order</button>
        </div>
    </form>
</div>

<script>
    const products = <?php echo json_encode($products); ?>;
    
    // Check for Prefill
    const prefillId = "<?php echo isset($_GET['prefill_id']) ? $_GET['prefill_id'] : ''; ?>";

    window.onload = function() {
        // Always add the first row initially
        addRow();

        if (prefillId) {
            const product = products.find(p => p.id == prefillId);
            if (product) {
                // Auto-select Supplier
                const supplierSelect = document.querySelector('select[name="supplier_id"]');
                if (supplierSelect && product.supplier_id) {
                    supplierSelect.value = product.supplier_id;
                }

                // Populate the row we just added
                // We don't need a timeout usually since addRow is synchronous, but we need the row ID.
                // The last added row is the target.
                const rows = document.querySelectorAll('#itemsBody tr');
                const lastRow = rows[rows.length - 1]; // Should be the only one
                
                if (lastRow) {
                    const rowId = lastRow.id;
                    const input = lastRow.querySelector('input[placeholder*="Select"]');
                    
                    if(input) {
                         // Simulate selection
                        input.value = `${product.sku} - ${product.name}`;
                        lastRow.querySelector('.product-id').value = product.id;
                        document.getElementById(`stock_${rowId}`).value = product.stock_quantity;
                        document.getElementById(`cost_${rowId}`).value = product.price_cost;
                        calculateTotal();
                    }
                }
            }
        }
    };
    
    function addRow() {
        const tbody = document.getElementById('itemsBody');
        const index = tbody.children.length; 
        const rowId = 'row_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);

        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.innerHTML = `
            <td>
                <div class="search-container" id="container_${rowId}">
                    <div style="position: relative;">
                        <input type="text" class="form-control" placeholder="Select or Search Product..." 
                               onfocus="this.select(); searchProduct(this, '${rowId}', true)" 
                               onkeyup="searchProduct(this, '${rowId}', false)" 
                               autocomplete="off" style="padding-right: 30px; cursor: pointer;">
                        <i class="fas fa-chevron-down" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #aaa; pointer-events: none;"></i>
                    </div>
                    <input type="hidden" name="items[${index}][product_id]" class="product-id" required>
                    <!-- Dropdown moved to body via JS to avoid clipping -->
                </div>
            </td>
            <td><input type="text" id="stock_${rowId}" class="form-control" readonly style="width: 80px; background: #f3f4f6; border:none;"></td>
            <td><input type="number" name="items[${index}][qty]" class="form-control" min="1" value="1" oninput="calculateTotal()" required style="width: 100px;"></td>
            <td><input type="number" name="items[${index}][cost]" id="cost_${rowId}" class="form-control" step="0.01" oninput="calculateTotal()" required style="width: 120px;"></td>
            <td id="subtotal_${rowId}" style="font-weight:bold; color: #0B6623;">0.00</td>
            <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove(); calculateTotal();"><i class="fas fa-trash"></i></button></td>
        `;
        tbody.appendChild(tr);
    }

    // Global variable to track active dropdown
    let activeDropdown = null;

    function searchProduct(input, rowId, forceShow = false) {
        // 1. Logic to handle "existing value" issue
        // If forceShow (click/focus), we treat query as empty to show list
        const query = forceShow ? '' : input.value.toLowerCase();
        
        // 2. Create or Get Dropdown (Append to Body to avoid clipping)
        let resultsDiv = document.getElementById(`results_${rowId}`);
        if (!resultsDiv) {
            resultsDiv = document.createElement('div');
            resultsDiv.id = `results_${rowId}`;
            resultsDiv.className = 'search-results'; // Uses existing CSS but fixed pos will be applied
            document.body.appendChild(resultsDiv);
        }

        // 3. Position Dropdown
        const rect = input.getBoundingClientRect();
        resultsDiv.style.position = 'fixed';
        resultsDiv.style.top = (rect.bottom + window.scrollY - window.scrollY) + 'px'; // fixed is relative to viewport
        resultsDiv.style.left = rect.left + 'px';
        resultsDiv.style.width = rect.width + 'px';
        resultsDiv.style.zIndex = '9999';

        activeDropdown = resultsDiv; // Track active

        // 4. Search Logic
        if (query.length === 0 && !forceShow) {
            resultsDiv.style.display = 'none';
            return;
        }

        const matches = products.filter(p => 
            p.name.toLowerCase().includes(query) || 
            p.sku.toLowerCase().includes(query)
        ).slice(0, 50);

        resultsDiv.innerHTML = '';
        if (matches.length > 0) {
            matches.forEach(p => {
                const div = document.createElement('div');
                div.className = 'search-item';
                div.innerHTML = `
                    <span class="sku">${p.sku}</span> - <span class="name">${p.name}</span>
                    <span class="stock">Stock: ${p.stock_quantity}</span>
                `;
                div.onclick = () => selectProduct(p, rowId, input, resultsDiv);
                resultsDiv.appendChild(div);
            });
            resultsDiv.style.display = 'block';
        } else {
             if (forceShow && products.length > 0) {
                 // Fallback if filter somehow fails but forceShow is on, implies weird state, 
                 // but normally empty query returns matches. 
                 // If NO matches on empty query, it means 0 products in DB.
                 resultsDiv.innerHTML = '<div class="search-item" style="color:#666;">No products available</div>';
                 resultsDiv.style.display = 'block';
             } else if (forceShow) {
                 resultsDiv.innerHTML = '<div class="search-item" style="color:red;">No products found</div>';
                 resultsDiv.style.display = 'block';
             } else {
                 resultsDiv.style.display = 'none';
             }
        }
    }

    // Hide dropdowns on scroll or resize to prevent misalignment
    // Hide dropdowns on scroll or resize to prevent misalignment
    // BUT allow scrolling inside the dropdown itself
    window.addEventListener('scroll', (e) => {
        if(activeDropdown && activeDropdown.contains(e.target)) {
            return; // Ignore scroll if it's inside the dropdown
        }
        if(activeDropdown) activeDropdown.style.display = 'none';
    }, true);
    window.addEventListener('resize', () => {
        if(activeDropdown) activeDropdown.style.display = 'none';
    });

    // Close when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-container') && !e.target.closest('.search-results')) {
            if (activeDropdown) activeDropdown.style.display = 'none';
        }
    });

    function selectProduct(p, rowId, input, resultsDiv) {
        input.value = `${p.sku} - ${p.name}`;
        document.querySelector(`#${rowId} .product-id`).value = p.id;
        document.getElementById(`stock_${rowId}`).value = p.stock_quantity;
        document.getElementById(`cost_${rowId}`).value = p.price_cost;
        resultsDiv.style.display = 'none';
        calculateTotal();
    }



    // Close search when clicking outside


    function updateRow(index, select) {
        // Legacy function retained just in case, but no longer used
    }

    function calculateTotal() {
        const rows = document.querySelectorAll('#itemsBody tr');
        let grandTotal = 0;

        rows.forEach((row) => {
            // Find inputs within the row specifically
            const qtyInput = row.querySelector('input[name*="[qty]"]');
            const costInput = row.querySelector('input[name*="[cost]"]');
            const subtotalCell = row.querySelector('td:nth-child(5)'); // 5th column is subtotal

            if (qtyInput && costInput && subtotalCell) {
                const qty = parseFloat(qtyInput.value) || 0;
                const cost = parseFloat(costInput.value) || 0;
                const subtotal = qty * cost;
                
                subtotalCell.textContent = subtotal.toFixed(2);
                grandTotal += subtotal;
            }
        });

        document.getElementById('grandTotal').textContent = 'RM ' + grandTotal.toFixed(2);
    }

    // Add first row by default handled by top script logic now
    // window.onload = addRow;
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
