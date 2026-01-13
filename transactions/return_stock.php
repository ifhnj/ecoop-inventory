<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();
$products = $pdo->query("SELECT * FROM products ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = $_POST['supplier_id'];
    $notes = $_POST['notes'];
    $items = $_POST['items']; // Array of [product_id, qty, reason]
    $user_id = $_SESSION['user_id'];

    if (empty($items)) {
        echo "<script>alert('Please select at least one item to return.');</script>";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Create Transaction (Type: return_out)
            $ref = 'RET-' . date('Ymd') . '-' . rand(100,999);
            $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, notes, total_amount, created_at) VALUES ('return_out', ?, ?, ?, 0, NOW())");
            $stmt->execute([$ref, $user_id, $notes]);
            $tx_id = $pdo->lastInsertId();

            $total_amount = 0;

            // 2. Process Items
            $stmt_item = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt_stock = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");

            foreach ($items as $item) {
                $pid = $item['product_id'];
                $qty = (int)$item['qty'];
                $cost = (float)$item['cost']; // Need cost for correct value tracking
                
                // Reason usually stored in item notes or main notes. 
                // Since we don't have item_notes column yet, we'll append to main notes or just rely on 'return_out' type.
                // Or better: Append reason to sub-notes if we had it. For now, we assume simple return.
                
                // Check if we have enough stock to return
                $check_stock = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ?");
                $check_stock->execute([$pid]);
                $current_stock = $check_stock->fetchColumn();

                if ($qty > $current_stock) {
                    throw new Exception("Insufficient stock for Product ID: $pid. You have $current_stock, trying to return $qty.");
                }

                $subtotal = $qty * $cost;
                $total_amount += $subtotal;

                // Insert Item
                $stmt_item->execute([$tx_id, $pid, $qty, $cost, $subtotal]);

                // Deduct Stock (Return to supplier means stock goes OUT from us)
                $stmt_stock->execute([$qty, $pid]);
            }

            // Update Total
            $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?")->execute([$total_amount, $tx_id]);

            $pdo->commit();
            echo "<script>alert('Return to Supplier Recorded! Ref: $ref'); window.location='index.php';</script>";

        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
        }
    }
}
?>

<div class="table-container" style="max-width: 900px; margin: 30px auto;">
    <h2>Return to Supplier (Stock Return)</h2>
    <p class="text-muted" style="margin-bottom: 20px; color: #dc2626 !important;">
        Use this form to return damaged, wrong, or excess items to the supplier.
        <br><strong>Warning:</strong> This will DEDUCT stock from your inventory.
    </p>

    <style>
        .search-container { position: relative; }
        .search-results {
            /* Position handled by JS */
            background: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            max-height: 250px;
            overflow-y: auto;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            display: none;
        }
        .search-item { padding: 10px 15px; cursor: pointer; border-bottom: 1px solid #f3f4f6; }
        .search-item:hover { background-color: #f3f4f6; color: #dc2626; } /* Red hover for return */
        .search-item .stock { float: right; color: #666; font-size: 0.9em; }
    </style>

    <form method="POST">
        <div class="form-group">
            <label>Select Supplier</label>
            <select name="supplier_id" class="form-control" required>
                <option value="">-- Choose Supplier --</option>
                <?php foreach($suppliers as $s): ?>
                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Reason for Return (Notes)</label>
            <textarea name="notes" class="form-control" placeholder="e.g. Received damaged goods, Wrong shipment, Excess quantity returned..." required></textarea>
        </div>

        <h4>Items to Return</h4>
        <table class="table table-bordered" id="returnTable">
            <thead>
                <tr>
                    <th width="40%">Product</th>
                    <th width="15%">Current Stock</th>
                    <th width="15%">Return Qty</th>
                    <th width="15%">Unit Cost</th>
                    <th width="15%">Action</th>
                </tr>
            </thead>
            <tbody id="returnBody">
                <!-- JS Rows -->
            </tbody>
        </table>

        <button type="button" class="btn btn-sm btn-secondary" onclick="addReturnRow()">+ Add Item</button>

        <div style="margin-top: 30px; text-align: right;">
            <button type="submit" class="btn btn-danger btn-lg" onclick="return confirm('Are you sure you want to return these items? Stock will be deducted.')">
                <i class="fas fa-undo"></i> Submit Return
            </button>
        </div>
    </form>
</div>

<script>
    const products = <?php echo json_encode($products); ?>;
    let activeDropdown = null;

    function addReturnRow() {
        const tbody = document.getElementById('returnBody');
        const index = tbody.children.length;
        const rowId = 'ret_' + Date.now();

        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.innerHTML = `
            <td>
                <div class="search-container">
                    <input type="text" class="form-control" placeholder="Search product..."
                           onfocus="this.select(); searchProduct(this, '${rowId}', true)"
                           onkeyup="searchProduct(this, '${rowId}', false)">
                    <i class="fas fa-chevron-down" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); color:#aaa; pointer-events:none;"></i>
                    <input type="hidden" name="items[${index}][product_id]" class="product-id" required>
                </div>
            </td>
            <td><input type="text" id="stock_${rowId}" class="form-control" readonly style="background:#f3f4f6; border:none;"></td>
            <td><input type="number" name="items[${index}][qty]" class="form-control" min="1" value="1" required></td>
            <td><input type="number" name="items[${index}][cost]" id="cost_${rowId}" class="form-control" step="0.01" readonly style="background:#f3f4f6;"></td>
            <td><button type="button" class="btn btn-sm btn-light text-danger" onclick="this.closest('tr').remove()"><i class="fas fa-trash"></i></button></td>
        `;
        tbody.appendChild(tr);
    }

    // Reuse similar search logic from stock_in but simpler
    function searchProduct(input, rowId, forceShow) {
        const query = forceShow ? '' : input.value.toLowerCase();
        let resultsDiv = document.getElementById('res_' + rowId);
        
        if (!resultsDiv) {
            resultsDiv = document.createElement('div');
            resultsDiv.id = 'res_' + rowId;
            resultsDiv.className = 'search-results';
            document.body.appendChild(resultsDiv);
        }

        activeDropdown = resultsDiv;
        
        // Position
        const rect = input.getBoundingClientRect();
        resultsDiv.style.position = 'fixed';
        resultsDiv.style.top = (rect.bottom) + 'px';
        resultsDiv.style.left = rect.left + 'px';
        resultsDiv.style.width = rect.width + 'px';
        resultsDiv.style.zIndex = 9999;
        
        if (query.length === 0 && !forceShow) { resultsDiv.style.display = 'none'; return; }

        const matches = products.filter(p => p.name.toLowerCase().includes(query) || p.sku.toLowerCase().includes(query)).slice(0,20);
        
        resultsDiv.innerHTML = '';
        if (matches.length > 0) {
            matches.forEach(p => {
                const div = document.createElement('div');
                div.className = 'search-item';
                div.innerHTML = `<span style="font-weight:600">${p.name}</span> <span class="stock">Qty: ${p.stock_quantity}</span><br><small>${p.sku}</small>`;
                div.onclick = () => selectProduct(p, rowId, input, resultsDiv);
                resultsDiv.appendChild(div);
            });
            resultsDiv.style.display = 'block';
        } else {
            resultsDiv.style.display = 'none';
        }
    }

    function selectProduct(p, rowId, input, resultsDiv) {
        input.value = p.name;
        document.querySelector(`#${rowId} .product-id`).value = p.id;
        document.getElementById(`stock_${rowId}`).value = p.stock_quantity;
        document.getElementById(`cost_${rowId}`).value = p.price_cost;
        resultsDiv.style.display = 'none';
    }

    // Global listeners
    window.addEventListener('scroll', (e) => {
        if(activeDropdown && activeDropdown.contains(e.target)) return;
        if(activeDropdown) activeDropdown.style.display = 'none';
    }, true);
    document.addEventListener('click', (e) => {
        if(!e.target.closest('.search-container') && !e.target.closest('.search-results')) {
            if(activeDropdown) activeDropdown.style.display = 'none';
        }
    });

    window.onload = addReturnRow;
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
