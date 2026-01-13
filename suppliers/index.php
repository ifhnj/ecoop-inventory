<?php
// suppliers/index.php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();

// --- AGGRESSIVE CLEANUP V2 (The Nuclear Option) ---
$keeper = $pdo->query("SELECT id FROM suppliers WHERE name LIKE '%Pustaka Rakyat (M) Sdn Bhd%' LIMIT 1")->fetchColumn();

// Find ALL duplicates (Anything starting with Pustaka but NOT having 'Sdn Bhd')
$removers = $pdo->query("SELECT id, name FROM suppliers WHERE name LIKE 'Pustaka%' AND name NOT LIKE '%Sdn Bhd%'")->fetchAll();

if ($keeper && !empty($removers)) {
    $count = 0;
    foreach ($removers as $rem) {
        $rem_id = $rem['id'];
        if ($rem_id == $keeper) continue; // Safety check
        
        // Merge Data
        $pdo->exec("UPDATE transactions SET supplier_id = $keeper WHERE supplier_id = $rem_id");
        $pdo->exec("UPDATE products SET supplier_id = $keeper WHERE supplier_id = $rem_id");
        
        // Delete Duplicate
        $del = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
        $del->execute([$rem_id]);
        $count++;
    }
    
    if ($count > 0) {
        echo "<div class='alert alert-warning'><strong>SYSTEM CLEANUP:</strong> Detected & Deleted $count duplicate 'Pustaka Rakyat' records. Data merged to Main ID: $keeper.</div>";
        // Refresh List
        $suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();
    }
}
// ----------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $contact = $_POST['contact'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];

    $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $contact, $phone, $email, $address]);
    redirect('index.php');
}
?>

<div class="header-title" style="margin-bottom: 20px; padding: 0 30px;">
    <h2>Supplier Management</h2>
</div>

<div style="display: flex; gap: 30px; padding: 0 30px;">
    <!-- Add Supplier Form -->
    <div class="card" style="flex: 1; height: fit-content;">
        <h3>Add New Supplier</h3>
        <form method="POST" style="margin-top: 20px;">
            <div class="form-group">
                <label>Company Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Contact Person</label>
                <input type="text" name="contact" class="form-control">
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" class="form-control">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save Supplier</button>
        </form>
    </div>

    <!-- Suppliers List -->
    <div class="table-container" style="flex: 2; margin: 0;">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($suppliers as $s): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($s['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($s['contact_person']); ?></td>
                    <td><?php echo htmlspecialchars($s['phone']); ?></td>
                    <td><?php echo htmlspecialchars($s['email']); ?></td>
                    <td><?php echo htmlspecialchars($s['address']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
