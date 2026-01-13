<?php
// transactions/stock_out.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

// Fetch Data
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.stock_quantity > 0 ORDER BY p.name")->fetchAll();

// POST LOGIC (PRODUCTION RESTORED)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference = "SALE-" . time(); 
    $notes = $_POST['notes'];
    $items = $_POST['items'] ?? [];

    if (empty($items)) {
        echo "<script>alert('Cart is empty!');</script>";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Explicitly set all ENUMs to avoid ambiguity
            // status='completed' (since it's a POS sale, it's done immediately)
            // delivery_status='delivered' (customer takes item)
            // payment_method dynamically from POST
            $payment_method = $_POST['payment_method'] ?? 'Cash';
            $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, notes, total_amount, status, delivery_status, payment_method, created_at) VALUES ('out', ?, ?, ?, 0, 'completed', 'delivered', ?, NOW())");
            
            // Handle potentially missing session user_id
            $uid = $_SESSION['user_id'] ?? 1; // Default to admin/system if session lost
            $stmt->execute([$reference, $uid, $notes, $payment_method]);
            
            $transaction_id = $pdo->lastInsertId();
            $total_amount = 0;

            foreach ($items as $item) {
                $pid = $item['product_id'];
                $qty = (int)$item['qty'];
                
                // Re-Check Stock
                // Lock row for update to prevent race condition (optional but good)
                $check = $pdo->prepare("SELECT stock_quantity, price_sale, type FROM products WHERE id = ?");
                $check->execute([$pid]);
                $pData = $check->fetch();

                if (!$pData) throw new Exception("Product ID $pid not found");
                if ($pData['stock_quantity'] < $qty) throw new Exception("Insufficient stock for Product $pid (Available: {$pData['stock_quantity']})");

                $price = $pData['price_sale'];
                $subtotal = $qty * $price;
                $total_amount += $subtotal;

                $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$transaction_id, $pid, $qty, $price, $subtotal]);

                // Deduct Stock
                if ($pData['type'] === 'bundle') {
                    $children = $pdo->prepare("SELECT child_id, quantity FROM product_bundles WHERE parent_id = ?");
                    $children->execute([$pid]);
                    while ($child = $children->fetch()) {
                        $deduct = $child['quantity'] * $qty;
                        $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?")->execute([$deduct, $child['child_id']]);
                    }
                } else {
                     $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?")->execute([$qty, $pid]);
                }
            }

            $pdo->prepare("UPDATE transactions SET total_amount = ? WHERE id = ?")->execute([$total_amount, $transaction_id]);
            $pdo->commit();
            
            // Correct Redirect Path: Go up one level to receipt.php
            echo "<script>window.location='../receipt.php?id=$transaction_id';</script>";

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            // Show alert and stay on page
            $safeMsg = addslashes($e->getMessage());
            echo "<script>alert('Transaction Failed: $safeMsg');</script>";
        }
    }
}
?>

<style>
/* POS Specific Styles */
.pos-container {
    display: flex;
    gap: 20px;
    height: calc(100vh - 100px);
    overflow: hidden;
    padding: 20px;
}
.pos-left {
    flex: 7;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    padding-right: 10px;
}
.pos-right {
    flex: 3;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    height: 100%;
}
.filter-bar {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.cat-btn {
    padding: 8px 16px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.2s;
}
.cat-btn:hover, .cat-btn.active {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}
.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 15px;
    padding-bottom: 20px;
}
.product-card {
    background: white;
    border-radius: 10px;
    padding: 15px;
    cursor: pointer;
    transition: all 0.2s;
    border: 1px solid #eee;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 140px;
}
.product-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    border-color: var(--accent-color);
}
.p-name { font-weight: 600; font-size: 0.95rem; margin-bottom: 5px; line-height: 1.2; }
.p-meta { font-size: 0.8rem; color: #666; }
.p-price { font-weight: 700; color: var(--primary-color); font-size: 1.1rem; margin-top: auto; }
.p-badge { background: #eee; font-size: 10px; padding: 2px 6px; border-radius: 4px; }

/* Cart Styles */
.cart-header { padding: 20px; border-bottom: 1px solid #eee; background: #f8f9fa; border-radius: 12px 12px 0 0; }
.cart-body { flex: 1; overflow-y: auto; padding: 10px; }
.cart-footer { padding: 20px; border-top: 1px solid #eee; background: #f8f9fa; border-radius: 0 0 12px 12px; }
.cart-item { display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #f0f0f0; }
.cart-item-info { flex: 1; }
.item-qty-input { width: 50px; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 4px; margin: 0 10px; }
.btn-del { color: red; background: none; border: none; cursor: pointer; }
</style>

<div class="pos-container">
    <!-- LEFT: PRODUCT CATALOG -->
    <div class="pos-left">
        <!-- Search & Filter -->
        <div style="margin-bottom: 15px; display: flex; gap: 10px;">
            <input type="text" id="searchInput" class="form-control" placeholder="🔍 Search product name or SKU..." onkeyup="filterProducts()">
        </div>
        
        <div class="filter-bar">
            <button class="cat-btn active" onclick="filterCat('all', this)">All</button>
            <?php foreach($categories as $c): ?>
                <button class="cat-btn" onclick="filterCat(<?php echo $c['id']; ?>, this)"><?php echo htmlspecialchars($c['name']); ?></button>
            <?php endforeach; ?>
        </div>

        <!-- Grid -->
        <div class="product-grid" id="productGrid">
            <?php foreach($products as $p): ?>
                <div class="product-card" 
                     data-name="<?php echo strtolower($p['name']); ?>" 
                     data-sku="<?php echo strtolower($p['sku']); ?>" 
                     data-cat="<?php echo $p['category_id']; ?>"
                     onclick="addToCart(<?php echo htmlspecialchars(json_encode($p)); ?>)">
                    
                    <div>
                        <div class="p-name"><?php echo htmlspecialchars($p['name']); ?></div>
                        <div class="p-meta">
                            <span class="p-badge"><?php echo htmlspecialchars($p['sku']); ?></span>
                            <!-- <br>Stock: <?php echo $p['stock_quantity']; ?> -->
                        </div>
                    </div>
                    <div class="p-price">RM <?php echo number_format($p['price_sale'], 2); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- RIGHT: CART -->
    <div class="pos-right">
        <form method="POST" id="posForm" style="height: 100%; display: flex; flex-direction: column;">
            <div class="cart-header">
                <h3>Current Sale</h3>
                <input type="text" name="notes" class="form-control" placeholder="Customer Name / Notes" style="font-size: 0.9rem; padding: 8px;">
            </div>
            
            <div class="cart-body" id="cartBody">
                <div style="text-align: center; color: #aaa; margin-top: 50px;" id="emptyMsg">
                    <i class="fas fa-shopping-basket" style="font-size: 2rem; margin-bottom: 10px;"></i><br>
                    Cart is empty
                </div>
                <!-- Cart Items will be injected here -->
            </div>

            <div class="cart-footer">
                <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: 700; margin-bottom: 15px;">
                    <span>Total:</span>
                    <span id="grandTotal">RM 0.00</span>
                </div>
                
                    <label style="font-weight: 600; font-size: 0.9rem; display: block; margin-bottom: 5px;">Payment Method</label>
                    <select name="payment_method" class="form-control" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ddd;" onchange="toggleBank(this.value)">
                        <option value="Cash">💵 Tunai (Cash)</option>
                        <option value="QR Pay">📷 QR Pay (DuitNow)</option>
                        <option value="Transfer">🏦 Online Transfer</option>
                    </select>
                    
                    <div id="bankDetails" style="display:none; margin-top: 10px; padding: 10px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; font-size: 0.85rem; color: #1e3a8a;">
                        <div style="font-weight: 600; margin-bottom: 2px;">Bank Transfer Details:</div>
                        Bank: <strong>RHB</strong><br>
                        Acc: <span style="font-family: monospace; font-size: 1rem; font-weight: 700;">15104900229390</span><br>
                        Name: <strong>Lim Seau Teng</strong>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: 1.1rem; padding: 15px;">
                    Checkout <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let cart = {}; // Object to store items: { id: { ...product, qty: 1 } }

function filterProducts() {
    const term = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('.product-card');
    
    // Reset category buttons if typing search? No, keep category filter active + search
    // Actually simplicity: Apply both filters
    const activeCatBtn = document.querySelector('.cat-btn.active');
    const activeCatId = activeCatBtn.innerText === 'All' ? 'all' : null; // Logic bit weird, rely on data attribute later
    
    // For now, let's just use the visibility logic
    applyFilters();
}

let currentCat = 'all';

function filterCat(catId, btn) {
    currentCat = catId;
    
    // Update active button
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    applyFilters();
}

function applyFilters() {
    const term = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('.product-card');
    
    cards.forEach(card => {
        const name = card.dataset.name;
        const sku = card.dataset.sku;
        const cat = card.dataset.cat;
        
        const matchesSearch = name.includes(term) || sku.includes(term);
        const matchesCat = currentCat === 'all' || cat == currentCat;
        
        if (matchesSearch && matchesCat) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function addToCart(product) {
    if (cart[product.id]) {
        if (cart[product.id].qty < product.stock_quantity) {
            cart[product.id].qty++;
        } else {
            alert('Max stock reached!');
        }
    } else {
        cart[product.id] = { ...product, qty: 1 };
    }
    renderCart();
}

function removeFromCart(id) {
    delete cart[id];
    renderCart();
}

function updateQty(id, newQty) {
    const p = cart[id];
    if (newQty <= 0) {
        removeFromCart(id);
    } else if (newQty > p.stock_quantity) {
        alert('Cannot exceed stock: ' + p.stock_quantity);
        cart[id].qty = p.stock_quantity;
    } else {
        cart[id].qty = parseInt(newQty);
    }
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cartBody');
    const emptyMsg = document.getElementById('emptyMsg');
    const totalEl = document.getElementById('grandTotal');
    
    container.innerHTML = '';
    
    // Check empty
    if (Object.keys(cart).length === 0) {
        if(emptyMsg) container.appendChild(emptyMsg);
        else container.innerHTML = '<div style="text-align: center; color: #aaa; margin-top: 50px;"><i class="fas fa-shopping-basket"></i><br>Cart is empty</div>';
        totalEl.textContent = 'RM 0.00';
        return;
    }

    let grandTotal = 0;
    let index = 0;

    for (let id in cart) {
        const item = cart[id];
        const subtotal = item.qty * item.price_sale;
        grandTotal += subtotal;
        
        const div = document.createElement('div');
        div.className = 'cart-item';
        div.innerHTML = `
            <div class="cart-item-info">
                <div style="font-weight:600; font-size:0.9rem;">${item.name}</div>
                <div style="font-size:0.8rem; color:#666;">RM ${parseFloat(item.price_sale).toFixed(2)}</div>
            </div>
            
            <div style="display:flex; align-items:center;">
                <input type="hidden" name="items[${index}][product_id]" value="${item.id}">
                <button type="button" class="btn-sm" style="background:#eee; border:none;" onclick="updateQty(${item.id}, ${item.qty - 1})">-</button>
                <input type="number" name="items[${index}][qty]" class="item-qty-input" value="${item.qty}" onchange="updateQty(${item.id}, this.value)">
                <button type="button" class="btn-sm" style="background:#eee; border:none;" onclick="updateQty(${item.id}, ${item.qty + 1})">+</button>
            </div>
            <div style="margin-left:10px; font-weight:600;">RM ${subtotal.toFixed(2)}</div>
            <button type="button" class="btn-del" onclick="removeFromCart(${item.id})" style="margin-left:10px;"><i class="fas fa-times"></i></button>
        `;
        container.appendChild(div);
        index++;
    }

    totalEl.textContent = 'RM ' + grandTotal.toFixed(2);
}

function toggleBank(val) {
    const el = document.getElementById('bankDetails');
    if (val === 'Transfer') {
        el.style.display = 'block';
    } else {
        el.style.display = 'none';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
