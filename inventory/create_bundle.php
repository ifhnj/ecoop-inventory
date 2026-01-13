<?php
// inventory/create_bundle.php
require_once __DIR__ . '/../includes/header.php';

// Fetch products with COST price for margin calculation
$products = $pdo->query("SELECT * FROM products WHERE type = 'single' ORDER BY name")->fetchAll();
$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $sku = $_POST['sku'];
    $price = $_POST['price'];
    $items = $_POST['items'] ?? []; 
    $is_promo = isset($_POST['is_promo']) ? 1 : 0; // New Promo Flag

    if (empty($items)) {
         echo "<script>alert('Error: Please add at least one item to the bundle.');</script>";
    } else {
        try {
            $pdo->beginTransaction();

            $category_id = $_POST['category_id'] ?: null; 
            
            // If marked as promo, maybe append "PROMO" to name or something? 
            // For now, we will just use the category or description if needed.
            // The user requested "System suggest... kalau staff nak proceed... category promo".
            // So if is_promo is ticked, we might want to prioritize a "Promotion" category if it exists, or just let them choose.
            // For simplicity, we stick to the chosen category.

            // 1. Calculate Total Cost
            $total_cost = 0;
            // We need to fetch costs again to be secure, or we can trust the POST input if we modify the form to send it.
            // Secure way: fetch from DB based on IDs.
            if (!empty($items)) {
                $ids = array_column($items, 'id');
                $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                $stmt = $pdo->prepare("SELECT id, price_cost FROM products WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $product_costs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                
                foreach ($items as $item) {
                    if (isset($product_costs[$item['id']])) {
                        $qty = (int)$item['qty'];
                        // If qty > 0
                        if ($qty > 0) {
                            $total_cost += $product_costs[$item['id']] * $qty;
                        }
                    }
                }
            }

            // 2. Create Bundle Product
            $stmt = $pdo->prepare("INSERT INTO products (sku, name, price_sale, price_cost, category_id, type, stock_quantity, status) VALUES (?, ?, ?, ?, ?, 'bundle', 9999, 'active')");
            $stmt->execute([$sku, $name, $price, $total_cost, $category_id]);
            $bundle_id = $pdo->lastInsertId();

            // 3. Add Bundle Items
            foreach ($items as $item) {
                if ($item['qty'] > 0) {
                    $stmt = $pdo->prepare("INSERT INTO product_bundles (parent_id, child_id, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$bundle_id, $item['id'], $item['qty']]);
                }
            }

            $pdo->commit();
            $_SESSION['flash_message'] = "Bundle <strong>" . htmlspecialchars($name) . "</strong> created successfully.";
            redirect('index.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $err = $e->getMessage();
            file_put_contents(__DIR__ . '/../debug_bundle_error.txt', date('Y-m-d H:i:s') . " Error: " . $err . "\n", FILE_APPEND);
            
            $err_js = addslashes($err);
            $err_html = htmlspecialchars($err);
            
            echo "<script>alert('Error: $err_js');</script>";
            echo "<div style='color:red; padding:20px; border:1px solid red; margin:20px;'><strong>Error:</strong> $err_html</div>";
        }
    }
}
?>

<!-- Add Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

<div class="table-container" style="max-width: 900px; margin: 30px auto;">
    <h2>Create New Bundle (Set / Hamper)</h2>
    <form method="POST">
        <div class="row">
            <div class="col-md-8">
                <div class="form-group">
                    <label>Bundle Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Back to School Set A" required>
                </div>
                <div class="form-group">
                    <label>SKU (Bundle Code)</label>
                    <input type="text" name="sku" class="form-control" placeholder="e.g. BUND-001" required>
                </div>
                
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">-- No Category --</option>
                        <?php foreach($cats as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <hr>

                <h4>Includes Items:</h4>
                
                <!-- Search and Add Section -->
                <div class="d-flex gap-2 mb-3">
                    <div style="flex-grow: 1;">
                        <select id="productSelect" class="form-control" style="width: 100%;">
                            <option></option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?php echo $p['id']; ?>" 
                                        data-price="<?php echo $p['price_sale']; ?>"
                                        data-cost="<?php echo $p['price_cost']; ?>">
                                    <?php echo htmlspecialchars($p['name']); ?> (RM <?php echo number_format($p['price_sale'], 2); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="addItem()">Add Item</button>
                </div>

                <!-- Selected Items Table -->
                <table class="table table-bordered" id="bundleTable">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="width: 120px;">Unit Price</th>
                            <th style="width: 100px;">Qty</th>
                            <th style="width: 80px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr id="emptyRow">
                            <td colspan="4" class="text-center text-muted">No items added yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pricing Intelligence Panel -->
            <div class="col-md-4">
                <div class="card bg-light border-0 shadow-sm sticky-top" style="top: 20px;">
                    <div class="card-header bg-white fw-bold">
                        <i class="fas fa-calculator me-2 text-primary"></i> Pricing Analysis
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <small class="text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Total Cost (Modal)</small>
                            <div class="h5 text-secondary" id="displayTotalCost">RM 0.00</div>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Standard Retail Price</small>
                            <div class="h4 text-dark fw-bold" id="displayTotalRetail">RM 0.00</div>
                        </div>
                        
                        <hr>
                        
                        <div class="form-group mb-3">
                            <label class="fw-bold text-primary">Your Bundle Price (RM)</label>
                            <input type="number" step="0.01" name="price" id="bundlePriceInput" class="form-control form-control-lg fw-bold border-primary" required oninput="calculateProfit()">
                            <small class="text-muted" id="discountNote"></small>
                        </div>
                        
                        <div class="alert p-2 mb-2" id="profitAlert" style="display:none; font-size: 0.9rem;">
                            <!-- Profit/Loss Message -->
                        </div>

                        <div class="form-check mt-3 mb-4">
                            <input class="form-check-input" type="checkbox" name="is_promo" id="promoCheck">
                            <label class="form-check-label" for="promoCheck">
                                Mark as <strong>Promotional Items</strong>
                            </label>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold">Save Bundle</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Add jQuery and Select2 JS -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#productSelect').select2({
        theme: 'bootstrap-5',
        placeholder: "Search for a product...",
        allowClear: true,
        width: '100%'
    });
});

let bundleItems = {}; // Store items to calc totals: { id: {price, cost, qty} }

function addItem() {
    var select = $('#productSelect');
    var id = select.val();
    
    var option = select.find('option:selected');
    var text = option.text(); 
    var price = parseFloat(option.data('price')) || 0;
    var cost = parseFloat(option.data('cost')) || 0; // Ensure cost is available
    
    if (!id) {
        alert("Please select a product first.");
        return;
    }

    if (bundleItems[id]) {
        alert("Item already added!");
        return;
    }

    // Add to state
    bundleItems[id] = { price: price, cost: cost, qty: 1 };

    $('#emptyRow').hide();

    var html = `
        <tr id="row-${id}">
            <td>
                ${text}
                <input type="hidden" name="items[${id}][id]" value="${id}">
                <input type="hidden" id="price-${id}" value="${price}">
                <input type="hidden" id="cost-${id}" value="${cost}">
            </td>
            <td>RM ${price.toFixed(2)}</td>
            <td>
                <input type="number" name="items[${id}][qty]" class="form-control form-control-sm" value="1" min="1" required onchange="updateQty(${id}, this.value)">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(${id})"><i class="fas fa-trash"></i></button>
            </td>
        </tr>
    `;

    $('#bundleTable tbody').append(html);
    select.val(null).trigger('change');
    
    recalculateTotals();
}

function updateQty(id, newQty) {
    if (bundleItems[id]) {
        bundleItems[id].qty = parseInt(newQty) || 0;
        recalculateTotals();
    }
}

function removeItem(id) {
    $('#row-' + id).remove();
    delete bundleItems[id];
    
    if (Object.keys(bundleItems).length === 0) { 
        $('#emptyRow').show();
    }
    recalculateTotals();
}

function recalculateTotals() {
    let totalCost = 0;
    let totalRetail = 0;

    for (let id in bundleItems) {
        let item = bundleItems[id];
        totalCost += item.cost * item.qty;
        totalRetail += item.price * item.qty;
    }

    $('#displayTotalCost').text('RM ' + totalCost.toFixed(2));
    $('#displayTotalRetail').text('RM ' + totalRetail.toFixed(2));
    
    // Auto-suggest price if input is empty
    let currentInput = $('#bundlePriceInput').val();
    if (currentInput === '' || parseFloat(currentInput) === 0) {
        $('#bundlePriceInput').val(totalRetail.toFixed(2));
    }

    // Store totals for validation
    $('#bundlePriceInput').data('totalCost', totalCost);
    $('#bundlePriceInput').data('totalRetail', totalRetail);

    calculateProfit();
}

function calculateProfit() {
    let inputPrice = parseFloat($('#bundlePriceInput').val()) || 0;
    let totalCost = parseFloat($('#bundlePriceInput').data('totalCost')) || 0;
    let totalRetail = parseFloat($('#bundlePriceInput').data('totalRetail')) || 0;

    let alertBox = $('#profitAlert');
    let discountNote = $('#discountNote');
    let promoCheck = $('#promoCheck');

    alertBox.hide().removeClass('alert-success alert-warning alert-danger');

    if (totalRetail > 0) {
        let diff = totalRetail - inputPrice;
        if (diff > 0) {
            let percentArr = ((diff / totalRetail) * 100).toFixed(1);
            discountNote.text(`Discount: RM ${diff.toFixed(2)} (${percentArr}%)`);
            // Suggest promo
            if (percentArr > 5) { // If > 5% discount
                 promoCheck.prop('checked', true);
            }
        } else {
            discountNote.text('');
            promoCheck.prop('checked', false);
        }
    }

    if (inputPrice > 0) {
        let profit = inputPrice - totalCost;
        if (profit < 0) {
            // LOSS WARNING
            alertBox.addClass('alert-danger').html(`<i class="fas fa-exclamation-triangle"></i> <strong>Warning! Loss of RM ${Math.abs(profit).toFixed(2)}</strong>`).slideDown();
        } else {
            // Profit
            // Check if profit margin is healthy (e.g., > 20%) - Optional logic
            let margin = ((profit / inputPrice) * 100).toFixed(1);
            alertBox.addClass('alert-success').html(`<i class="fas fa-check-circle"></i> Estimated Profit: <strong>RM ${profit.toFixed(2)} (${margin}%)</strong>`).slideDown();
        }
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
