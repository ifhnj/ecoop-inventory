<?php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

$today = date('Y-m-d');
$id = $_GET['id'] ?? null;

// 1. Validate Request
if (!$id) {
    echo "<script>alert('Invalid Request'); window.location='index.php';</script>";
    exit;
}

// 2. Fetch Existing Record
$stmt = $pdo->prepare("SELECT * FROM daily_sales_log WHERE id = ?");
$stmt->execute([$id]);
$record = $stmt->fetch();

if (!$record) {
    echo "<script>alert('Rekod tidak dijumpai.'); window.location='index.php';</script>";
    exit;
}

// Optional: Prevent editing past reports? (User didn't specify, but safer to allow only today for now or all? User asked "tersalah key in", implying immediate fix. Let's allow all for admin, or just today for staff. For simplicity, allow all for now, but focus on UI).
// Actually, usually closing is for *that day*. Editing history is risky. 
// Let's restrict to 'today' only or Admin.
if ($record['date'] !== $today && $_SESSION['role'] !== 'admin') {
     echo "<script>alert('Maaf, anda hanya boleh kemaskini laporan hari ini sahaja.'); window.location='index.php';</script>";
     exit;
}

// 3. Re-Calculate Sales (To ensure fresh data if they fixed transactions)
// NOTE: We rely on the date of the RECORD, not necessarily today (if admin edits old one).
$target_date = $record['date'];

$sql = "SELECT 
            SUM(ti.quantity * ti.unit_price) as subtotal,
            c.name as category_name
        FROM transactions t
        JOIN transaction_items ti ON t.id = ti.transaction_id
        JOIN products p ON ti.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        WHERE DATE(t.created_at) = ? AND t.status = 'completed'
        GROUP BY c.name";

$stmt = $pdo->prepare($sql);
$stmt->execute([$target_date]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_sales = 0;
$sales_photostat = 0;
$sales_goods = 0;

foreach ($results as $row) {
    $amount = (float)$row['subtotal'];
    $total_sales += $amount;
    
    if (stripos($row['category_name'], 'Service') !== false || stripos($row['category_name'], 'Fotostat') !== false || stripos($row['category_name'], 'Perkhidmatan') !== false) {
        $sales_photostat += $amount;
    } else {
        $sales_goods += $amount;
    }
}

// 4. Handle Update Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capture User Inputs (Editable)
    $sales_goods_input = isset($_POST['sales_goods']) ? (float)$_POST['sales_goods'] : 0.00;
    $sales_photostat_input = isset($_POST['sales_photostat']) ? (float)$_POST['sales_photostat'] : 0.00;
    
    // Recalculate Total
    $total_sales_input = $sales_goods_input + $sales_photostat_input;

    $salary_taken = isset($_POST['salary_taken']) ? 30.00 : 0.00;
    $notes = $_POST['notes'];
    $userId = $_SESSION['user_id'];
    
    // Update the record
    $updateSql = "UPDATE daily_sales_log SET 
                    total_sales = ?, 
                    sales_goods = ?, 
                    sales_photostat = ?, 
                    salary_taken = ?, 
                    notes = ?,
                    user_id = ? 
                  WHERE id = ?";
    $stmt = $pdo->prepare($updateSql);
    $stmt->execute([$total_sales_input, $sales_goods_input, $sales_photostat_input, $salary_taken, $notes, $userId, $id]);
    
    echo "<script>alert('Laporan berjaya dikemaskini!'); window.location='index.php';</script>";
    exit;
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <!-- Header Removed -->

                <div class="card-body p-4">
                    <!-- Clean Corporate/Receipt Style CSS -->
                    <style>
                        .receipt-row {
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            padding: 1rem 0;
                            border-bottom: 1px dashed #e2e8f0;
                        }
                        .receipt-row:last-child {
                            border-bottom: none;
                        }
                        .receipt-label {
                            font-size: 0.95rem;
                            color: #64748b;
                            font-weight: 500;
                        }
                        .receipt-value {
                            font-size: 1.1rem;
                            font-weight: 700;
                            color: #1e293b;
                            font-family: 'Segoe UI', monospace;
                        }
                        .total-row {
                            background-color: #f8fafc;
                            border-radius: 12px;
                            padding: 1.5rem;
                            margin-top: 1rem;
                            border: 1px solid #e2e8f0;
                        }
                        .btn-submit {
                            transition: transform 0.2s;
                        }
                        .btn-submit:hover {
                            transform: translateY(-2px);
                        }
                    </style>

                    <form method="POST">
                        
                        <!-- Header Context -->
                         <div class="text-center mb-4 pt-2">
                            <h4 class="fw-bold text-dark mb-1">Kemaskini Laporan</h4>
                            <p class="text-muted small text-uppercase" style="letter-spacing: 1px;"><?php echo date('d F Y', strtotime($target_date)); ?></p>
                        </div>

                        <!-- 1. The Numbers -->
                        <div class="mb-4">
                            <!-- Items -->
                            <div class="receipt-row">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-shopping-cart text-secondary me-3" style="width: 20px; text-align: center;"></i>
                                    <span class="receipt-label">Jualan Kedai (Runcit)</span>
                                </div>
                                <!-- Pre-fill with EXISTING RECORD values, not the re-calculated ones (in case previous manual edit differed from system) -->
                                <input type="number" step="0.01" name="sales_goods" id="input_goods" class="form-control text-end fw-bold" style="width: 150px; border: 1px solid #ccc;" value="<?php echo number_format($record['sales_goods'], 2, '.', ''); ?>" oninput="calculateTotal()">
                            </div>

                            <div class="receipt-row">
                                <div class="d-flex align-items-center">
                                     <i class="fas fa-print text-secondary me-3" style="width: 20px; text-align: center;"></i>
                                    <span class="receipt-label">Perkhidmatan Fotostat</span>
                                </div>
                                <input type="number" step="0.01" name="sales_photostat" id="input_photostat" class="form-control text-end fw-bold" style="width: 150px; border: 1px solid #ccc;" value="<?php echo number_format($record['sales_photostat'], 2, '.', ''); ?>" oninput="calculateTotal()">
                            </div>

                            <!-- Total -->
                            <div class="total-row d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 text-muted text-uppercase small fw-bold" style="letter-spacing: 1px;">Jumlah Baru</h6>
                                    <div class="small text-muted">Dikira Semula Automatik</div>
                                </div>
                                <h1 class="mb-0 fw-bolder text-dark">RM <span id="display_total"><?php echo number_format($record['total_sales'], 2); ?></span></h1>
                            </div>
                            
                            <script>
                                function calculateTotal() {
                                    let goods = parseFloat(document.getElementById('input_goods').value) || 0;
                                    let photo = parseFloat(document.getElementById('input_photostat').value) || 0;
                                    let total = goods + photo;
                                    document.getElementById('display_total').innerText = total.toFixed(2);
                                }
                            </script>
                        </div>

                        <!-- 2. Staff Salary (Clean Row) -->
                        <div class="mb-4 py-3 border-top border-bottom">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <!-- Clean Icon without background -->
                                    <i class="fas fa-hand-holding-usd fa-lg text-dark me-3"></i>
                                    <div>
                                        <span class="d-block fw-bold text-dark">Ambil Gaji (RM 30)</span>
                                        <small class="text-muted">Status untuk tarikh ini</small>
                                    </div>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="salaryCheck" name="salary_taken" value="1" style="width: 3rem; height: 1.6rem; cursor: pointer;"
                                    <?php echo ($record['salary_taken'] > 0) ? 'checked' : ''; ?>>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Notes -->
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-secondary">Catatan Tambahan</label>
                            <textarea name="notes" class="form-control bg-light border-0 text-dark" rows="2" placeholder="Nota..." style="border-radius: 8px;"><?php echo htmlspecialchars($record['notes']); ?></textarea>
                        </div>
                        
                        <!-- 4. Verification -->
                        <div class="mb-4 p-3 bg-white rounded-3 d-flex align-items-start border">
                             <input class="form-check-input mt-1 me-3" type="checkbox" required id="certifyCheck" style="min-width: 1.2rem; min-height: 1.2rem; cursor: pointer;">
                             <div>
                                 <label class="form-check-label fw-bold text-dark small" for="certifyCheck" style="cursor: pointer;">
                                     Pengesahan Editor
                                 </label>
                                 <div class="small text-muted lh-sm mt-1">
                                     Saya, <strong class="text-dark"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Staff'); ?></strong>, mengesahkan pembetulan ini.
                                 </div>
                             </div>
                        </div>

                        <!-- Action -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-warning py-3 rounded-3 fw-bold shadow-sm btn-submit" style="letter-spacing: 0.5px;">
                                SIMPAN PERUBAHAN
                            </button>
                            <a href="index.php" class="btn btn-link text-decoration-none text-muted mt-2 small">Batalkan</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
