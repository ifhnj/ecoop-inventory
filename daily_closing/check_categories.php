<?php
require_once '../includes/header.php';
requireRole(['admin', 'staff']);

$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="fw-bold text-dark mb-4">Semakan Kategori (Diagnostic)</h4>
                    <p class="text-muted mb-4">
                        Sistem mengasingkan jualan berdasarkan <strong>Nama Kategori</strong>.
                        <br>Semak senarai di bawah untuk pastikan kategori anda betul.
                    </p>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Kategori</th>
                                    <th>Status Klasifikasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($categories as $c): 
                                    $name = $c['name'];
                                    $is_photostat = false;
                                    // Logic same as create.php
                                    if (stripos($name, 'Service') !== false || stripos($name, 'Fotostat') !== false || stripos($name, 'Perkhidmatan') !== false) {
                                        $is_photostat = true;
                                    }
                                ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($name); ?></td>
                                    <td>
                                        <?php if($is_photostat): ?>
                                            <span class="badge bg-info text-dark">
                                                <i class="fas fa-print me-1"></i> FOTOSTAT / SERVIS
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-shopping-cart me-1"></i> JUALAN runcit
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-info mt-4">
                        <small>
                            <i class="fas fa-info-circle me-1"></i> 
                            Jika salah, sila rename kategori anda di menu <strong>Inventory > Categories</strong>. 
                            Pastikan ada perkataan "Fotostat", "Service", atau "Perkhidmatan" jika mahu masuk group Fotostat.
                        </small>
                    </div>

                    <div class="text-center mt-3">
                        <a href="index.php" class="btn btn-secondary">Kembali ke Closing</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
