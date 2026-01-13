<?php
// inventory/add_category.php
require_once __DIR__ . '/../includes/header.php';
requireRole(['admin', 'staff']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    
    if (!empty($name)) {
        try {
            // Check if exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetchColumn() > 0) {
                echo "<script>alert('Category already exists!');</script>";
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$name]);
                
                $_SESSION['flash_message'] = "Category <strong>" . htmlspecialchars($name) . "</strong> added successfully.";
                redirect('index.php');
            }
        } catch (Exception $e) {
            echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}
?>

<div class="table-container" style="max-width: 600px; margin: 30px auto;">
    <h2>Add New Category</h2>
    
    <form method="POST">
        <div class="form-group">
            <label>Category Name</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Stationery, Snacks" required autofocus>
        </div>
        
        <button type="submit" class="btn btn-primary">Save Category</button>
        <a href="index.php" class="btn" style="background: #eee;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
