<?php
require_once '../includes/db.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    if ($action === 'monthly_sales') {
        // Requires: tblsale(sale_date, quantity_sold)
        $stmt = $conn->prepare("
            SELECT DATE_FORMAT(sale_date, '%Y-%m') AS month, 
                   SUM(quantity_sold) AS total_sales
            FROM tblsale
            GROUP BY month
            ORDER BY month ASC
        ");
        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($action === 'top_products') {
        // Requires: tblsale(item_id, quantity_sold), tblinventory(item_id, item_name)
        $stmt = $conn->prepare("
            SELECT i.item_name, SUM(s.quantity_sold) AS total_sold
            FROM tblsale s
            JOIN tblinventory i ON s.item_id = i.item_id
            GROUP BY s.item_id
            ORDER BY total_sold DESC
            LIMIT 5
        ");
        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($action === 'category_distribution') {
        // Requires: tblinventory(category)
        $stmt = $conn->prepare("
            SELECT category, COUNT(*) AS count
            FROM tblinventory
            GROUP BY category
        ");
        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($action === 'supplier_stock_count') {
        // Requires: tblinventory(supplier_id), tblsupplier(supplier_id, company_name)
        $stmt = $conn->prepare("
            SELECT s.company_name, COUNT(i.item_id) AS total_items
            FROM tblsupplier s
            JOIN tblinventory i ON s.supplier_id = i.supplier_id
            GROUP BY s.company_name
        ");
        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($action === 'low_stock_summary') {
        // Requires: tblinventory(item_name, quantity, stock_threshold)
        $stmt = $conn->prepare("
            SELECT item_name, quantity, stock_threshold
            FROM tblinventory
            WHERE quantity <= stock_threshold
        ");
        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    // Fallback
    echo json_encode(['error' => 'Invalid action']);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}