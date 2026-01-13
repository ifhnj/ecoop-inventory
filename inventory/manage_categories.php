<?php
// inventory/manage_categories.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

$edit_mode = false;
$edit_data = null;

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_message'] = "Category deleted successfully.";
    } catch (Exception $e) {
        $_SESSION['flash_message'] = "Error: " . $e->getMessage();
    }
    redirect('manage_categories.php');
}

// Handle Edit Fetch
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $edit_data = $stmt->fetch();
    if ($edit_data) {
        $edit_mode = true;
    }
}

// Handle Form Submit (Add/Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $id = $_POST['id'] ?? null;
    
    if (!empty($name)) {
        try {
            if ($id) {
                // Update
                $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
                $stmt->execute([$name, $id]);
                $_SESSION['flash_message'] = "Category updated successfully.";
            } else {
                // Insert
                // Check duplicate
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE name = ?");
                $stmt->execute([$name]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception("Category already exists!");
                }
                
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$name]);
                $_SESSION['flash_message'] = "Category added successfully.";
            }
            redirect('manage_categories.php');
        } catch (Exception $e) {
            echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}

// Fetch All Categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<div class="table-container" style="max-width: 800px; margin: 30px auto;">
    <h2>Manage Categories</h2>

    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $_SESSION['flash_message']; ?>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
    <?php endif; ?>

    <!-- Add/Edit Form -->
    <div style="margin-bottom: 30px;">
        <h4 style="margin-bottom: 15px;"><?php echo $edit_mode ? 'Edit Category' : 'Add New Category'; ?></h4>
        <form method="POST">
            <?php if($edit_mode): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-9">
                    <div class="form-group">
                        <label>Category Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Stationery, Snacks" value="<?php echo $edit_mode ? htmlspecialchars($edit_data['name']) : ''; ?>" required autofocus>
                    </div>
                </div>
                <div class="col-md-3 d-flex align-items-end mb-3">
                    <button type="submit" class="btn btn-<?php echo $edit_mode ? 'warning' : 'primary'; ?> w-100 fw-bold">
                        <?php echo $edit_mode ? 'Update' : 'Save Category'; ?>
                    </button>
                    <?php if($edit_mode): ?>
                    <a href="manage_categories.php" class="btn btn-secondary ms-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <hr>

    <!-- Category List -->
    <h4 class="mt-4 mb-3">Existing Categories</h4>
    <table class="table table-hover align-middle">
        <thead class="bg-light">
            <tr>
                <th>Category Name</th>
                <th style="width: 150px;" class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $c): ?>
            <tr>
                <td class="fw-bold"><?php echo htmlspecialchars($c['name']); ?></td>
                <td class="text-center">
                    <a href="manage_categories.php?edit=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <a href="manage_categories.php?delete=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure? Products in this category will become Uncategorized.')" title="Delete">
                        <i class="fas fa-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($categories)): ?>
                <tr><td colspan="2" class="text-center text-muted">No categories found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div class="mt-4">
        <a href="index.php" class="btn" style="background: #eee;">Back to Inventory</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
