<?php
// supplier/create_delivery.php
require_once __DIR__ . '/../includes/header.php';

if ($_SESSION['role'] !== 'supplier') {
    redirect('../auth/login.php');
}

$products = $pdo->query("SELECT * FROM products ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference = $_POST['reference'];
    $items = $_POST['items'];
    $notes = $_POST['notes'];
    
    try {
        $pdo->beginTransaction();

        // Create Transaction (Pending)
        // User ID is the Supplier's ID
        $stmt = $pdo->prepare("INSERT INTO transactions (type, reference_no, user_id, notes, total_amount, status, delivery_status) VALUES ('in', ?, ?, ?, 0, 'pending', 'pending')");
        // Prepend logic to notes or rely on user_id to identify supplier
        $stmt->execute([$reference, $_SESSION['user_id'], $notes]);
        $transaction_id = $pdo->lastInsertId();

        $total_amount = 0;

        foreach ($items as $item) {
            $pid = $item['product_id'];
            $qty = (int)$item['qty'];
            // Supplier might not key in Cost Price? Let's assume they do or we fetch current.
            // Requirement says "Tarikh, kuantiti, produk". No mention of price.
            // Let's assume price is 0 or fetched from product standard cost if not provided.
            // But usually invoice has price. We'll add input.
            $cost = 0; // Default if not provided
            
            // Insert Item
            $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, 0)");
            $stmt->execute([$transaction_id, $pid, $qty, $cost]);
        }

        $pdo->commit();
        echo "<script>alert('Delivery Recorded! Admin will verify upon arrival.'); window.location='dashboard.php';</script>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
}
?>

<div class="table-container" style="max-width: 800px; margin: 30px auto;">
    <h2>Add Supply History (Delivery Advice)</h2>
    <p style="color:#666; margin-bottom:20px;">Use this form to inform the Co-op about incoming supplies.</p>
    
    <form method="POST">
        <div class="form-group">
            <label>Reference / Invoice No</label>
            <input type="text" name="reference" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label>Notes / Remarks</label>
            <textarea name="notes" class="form-control" rows="2"></textarea>
        </div>

        <h4>Items</h4>
        <table class="table" id="itemTable">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="itemBody">
                <tr>
                   <td>
                       <select name="items[0][product_id]" class="form-control" required>
                           <option value="">Select Product</option>
                           <?php foreach($products as $p): ?>
                               <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                           <?php endforeach; ?>
                       </select>
                   </td>
                   <td>
                       <input type="number" name="items[0][qty]" class="form-control" min="1" required>
                   </td>
                   <td></td>
                </tr>
            </tbody>
        </table>
        
        <button type="button" class="btn btn-sm btn-secondary" onclick="addItem()">+ Add Item</button>
        <br><br>
        <button type="submit" class="btn btn-primary" style="width:100%">Submit Delivery Record</button>
    </form>
</div>

<script>
let rowCount = 1;
function addItem() {
    const tbody = document.getElementById('itemBody');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>
           <select name="items[${rowCount}][product_id]" class="form-control" required>
               <option value="">Select Product</option>
               <?php foreach($products as $p): ?>
                   <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
               <?php endforeach; ?>
           </select>
       </td>
       <td>
           <input type="number" name="items[${rowCount}][qty]" class="form-control" min="1" required>
       </td>
       <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()">X</button></td>
    `;
    tbody.appendChild(tr);
    rowCount++;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
