<?php
require_once '../includes/header.php';
requireRole(['admin']);

// Logic to Backfill Daily Closing Reports from Transaction History

echo "<div class='container py-5'>";
echo "<div class='card shadow-sm'><div class='card-body'>";
echo "<h3 class='fw-bold mb-4'>Generating Past Closing Reports...</h3>";

try {
    // 1. Get all distinct dates from transactions that DON'T have a closing log yet
    // We want to process ALL dates available in transactions to ensure history is complete
    $sql_dates = "SELECT DISTINCT DATE(created_at) as trans_date 
                  FROM transactions 
                  WHERE status = 'completed' 
                  AND DATE(created_at) NOT IN (SELECT date FROM daily_sales_log)
                  ORDER BY trans_date DESC";
    
    $dates = $pdo->query($sql_dates)->fetchAll(PDO::FETCH_COLUMN);

    if (empty($dates)) {
        echo "<div class='alert alert-info'>No missing reports found. All transaction dates already have closing reports!</div>";
    } else {
        echo "<p>Found <strong>" . count($dates) . "</strong> days with missing reports. Processing...</p>";
        echo "<ul class='list-group mb-4'>";

        $count = 0;
        foreach ($dates as $date) {
            // 2. Aggregate Data for this Date (Same logic as create.php)
            $sql_calc = "SELECT 
                            SUM(ti.quantity * ti.unit_price) as subtotal,
                            c.name as category_name
                        FROM transactions t
                        JOIN transaction_items ti ON t.id = ti.transaction_id
                        JOIN products p ON ti.product_id = p.id
                        JOIN categories c ON p.category_id = c.id
                        WHERE DATE(t.created_at) = ? AND t.status = 'completed'
                        GROUP BY c.name";

            $stmt_calc = $pdo->prepare($sql_calc);
            $stmt_calc->execute([$date]);
            $results = $stmt_calc->fetchAll(PDO::FETCH_ASSOC);

            $total_sales = 0;
            $sales_photostat = 0;
            $sales_goods = 0;

            foreach ($results as $row) {
                $amount = (float)$row['subtotal'];
                $total_sales += $amount;
                
                // Categorization Logic
                if (stripos($row['category_name'], 'Service') !== false || stripos($row['category_name'], 'Fotostat') !== false || stripos($row['category_name'], 'Perkhidmatan') !== false) {
                    $sales_photostat += $amount;
                } else {
                    $sales_goods += $amount;
                }
            }

            // 3. Insert into daily_sales_log
            // We use a default user_id (e.g., current admin) and 0 salary for backfilled data
            $insert_sql = "INSERT INTO daily_sales_log (user_id, date, total_sales, sales_goods, sales_photostat, salary_taken, notes, created_at) 
                           VALUES (?, ?, ?, ?, ?, 0, 'Auto-generated from history', ?)";
            
            // Set created_at to 2 PM of that day as requested ("tutup pukul 2pm")
            $closing_time = $date . " 14:00:00"; 
            
            $stmt_insert = $pdo->prepare($insert_sql);
            $stmt_insert->execute([$_SESSION['user_id'], $date, $total_sales, $sales_goods, $sales_photostat, $closing_time]);

            echo "<li class='list-group-item d-flex justify-content-between align-items-center'>
                    <span><i class='fas fa-calendar-check text-success me-2'></i> " . date('d M Y', strtotime($date)) . "</span>
                    <span class='badge bg-primary rounded-pill'>RM " . number_format($total_sales, 2) . "</span>
                  </li>";
            $count++;
        }
        echo "</ul>";
        echo "<div class='alert alert-success'>Successfully backfilled <strong>$count</strong> reports!</div>";
    }

    echo "<a href='index.php' class='btn btn-lg btn-success w-100'>Go to Dashboard</a>";

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}

echo "</div></div></div>";
require_once '../includes/footer.php';
?>
