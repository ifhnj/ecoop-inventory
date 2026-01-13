<?php
include '../includes/db.php';

header('Content-Type: application/json');

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $user_id = $_POST['user_id'] ?? null;
  $item_ids = $_POST['item_id'] ?? [];
  $quantities = $_POST['quantity'] ?? [];

  if(!$user_id){
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
  }

  if(count($item_ids) === 0){
    echo json_encode(['success' => false, 'message' => 'No items selected']);
    exit;
  }

  try {
    $conn->beginTransaction();

    // Insert transaction
    $stmt = $conn->prepare("INSERT INTO tbltransaction (USER_ID, TRANSACTION_DATE) VALUES (?, NOW())");
    $stmt->execute([$user_id]);
    $transaction_id = $conn->lastInsertId();

    // Loop each item, insert detail & update stock
    $stmtDetail = $conn->prepare("INSERT INTO tbltransaction_details (TRANSACTION_ID, ITEM_ID, QUANTITY_SOLD, UNIT_PRICE, TOTAL_PRICE) VALUES (?, ?, ?, (SELECT UNIT_PRICE FROM tblinventory WHERE ITEM_ID = ?), ?)");
    $stmtUpdateStock = $conn->prepare("UPDATE tblinventory SET QUANTITY = QUANTITY - ? WHERE ITEM_ID = ? AND QUANTITY >= ?");

    for($i=0; $i<count($item_ids); $i++){
      $item_id = $item_ids[$i];
      $qty = (int)$quantities[$i];

      if($qty < 1){
        throw new Exception('Quantity must be at least 1');
      }

      // Check stock availability
      $checkStmt = $conn->prepare("SELECT QUANTITY, UNIT_PRICE FROM tblinventory WHERE ITEM_ID = ?");
      $checkStmt->execute([$item_id]);
      $item = $checkStmt->fetch(PDO::FETCH_ASSOC);
      if(!$item || $item['QUANTITY'] < $qty){
        throw new Exception('Insufficient stock for item ID ' . $item_id);
      }

      $totalPrice = $item['UNIT_PRICE'] * $qty;

      $stmtDetail->execute([$transaction_id, $item_id, $qty, $item_id, $totalPrice]);
      $stmtUpdateStock->execute([$qty, $item_id, $qty]);
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Transaction recorded successfully!']);
  } catch (Exception $e){
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
} else {
  echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
