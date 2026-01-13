<?php
include '../includes/auth_staff.php'; // atau auth_admin.php ikut sistem anda
include '../includes/db.php';

header('Content-Type: application/json');

// Pastikan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Terima data JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['items']) || !is_array($input['items']) || count($input['items']) === 0) {
    echo json_encode(['success' => false, 'message' => 'No items provided']);
    exit;
}

// Ambil user_id dari session (pastikan dah login)
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
$user_id = $_SESSION['user_id'];

try {
    $conn->beginTransaction();

    // Masukkan transaksi utama (tbltransaction)
    $stmt = $conn->prepare("INSERT INTO tbltransaction (user_id, transaction_date) VALUES (?, NOW())");
    $stmt->execute([$user_id]);
    $transaction_id = $conn->lastInsertId();

    // Siapkan statement update stok
    $stmtUpdateStock = $conn->prepare("UPDATE tblinventory SET quantity = quantity - ? WHERE item_id = ? AND quantity >= ?");

    // Siapkan statement insert detail transaksi
    $stmtInsertDetail = $conn->prepare("INSERT INTO tbltransaction_items (transaction_id, item_id, quantity, unit_price) VALUES (?, ?, ?, ?)");

    // Loop setiap item
    foreach ($input['items'] as $item) {
        $item_id = (int)$item['item_id'];
        $qty = (int)$item['quantity'];
        if ($qty < 1) throw new Exception('Quantity must be at least 1');

        // Cek stok dulu
        $stmtCheck = $conn->prepare("SELECT quantity, unit_price FROM tblinventory WHERE item_id = ?");
        $stmtCheck->execute([$item_id]);
        $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new Exception("Item ID $item_id not found");
        if ($row['quantity'] < $qty) throw new Exception("Insufficient stock for item ID $item_id");

        // Insert detail transaksi
        $stmtInsertDetail->execute([$transaction_id, $item_id, $qty, $row['unit_price']]);

        // Update stok
        $updated = $stmtUpdateStock->execute([$qty, $item_id, $qty]);
        if (!$updated) throw new Exception("Failed to update stock for item ID $item_id");
    }

    $conn->commit();

    echo json_encode(['success' => true, 'message' => 'Transaction recorded successfully']);

} catch (Exception $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
