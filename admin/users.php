<?php
// admin/users.php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$edit_mode = false;
$edit_data = null;

// --- HANDLE ACTIONS ---

// 1. Approve / Reject / Delete / Reset Password
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    try {
        if ($action == 'approve') {
            $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$id]);
            $_SESSION['flash_message'] = "User approved successfully.";
        } 
        elseif ($action == 'reject') {
            $pdo->prepare("UPDATE users SET status = 'rejected' WHERE id = ?")->execute([$id]);
            $_SESSION['flash_message'] = "User rejected.";
        } 
        elseif ($action == 'delete') {
            if ($id == $_SESSION['user_id']) {
                echo "<script>alert('Cannot delete yourself!'); window.location='users.php';</script>";
                exit;
            }
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            $_SESSION['flash_message'] = "User deleted successfully.";
        }
        elseif ($action == 'reset_password') {
            $default_pass = 'Ecoop123!';
            $hash = password_hash($default_pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $id]);
            $_SESSION['flash_message'] = "Password reset to <strong>$default_pass</strong>";
        }
    } catch (Exception $e) {
        $_SESSION['flash_message'] = "Error: " . $e->getMessage();
    }
    redirect('users.php');
}

// 2. Fetch for Edit
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $edit_data = $stmt->fetch();
    if ($edit_data) {
        $edit_mode = true;
    }
}

// 3. Handle Form Submit (Add / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    $email = trim($_POST['email']);
    $id = $_POST['id'] ?? null;

    try {
        if ($id) {
            // Update
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, role = ? WHERE id = ?");
            $stmt->execute([$full_name, $username, $email, $role, $id]);
            $_SESSION['flash_message'] = "User updated successfully.";
        } else {
            // Insert New
            // Check username duplicate
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Username '$username' already exists.");
            }

            $password = trim($_POST['password']);
            if (empty($password)) throw new Exception("Password is required for new users.");
            
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, email, role, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$full_name, $username, $hash, $email, $role]);
            $_SESSION['flash_message'] = "User created successfully.";
        }
        redirect('users.php');

    } catch (Exception $e) {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}

// --- FETCH DATA ---
$pending_users = $pdo->query("SELECT * FROM users WHERE status = 'pending' ORDER BY created_at DESC")->fetchAll();
// Fetch active/supplier users (excluding pending)
$all_users = $pdo->query("SELECT * FROM users WHERE status != 'pending' ORDER BY role, full_name")->fetchAll();
?>

<div class="table-container" style="max-width: 1000px; margin: 30px auto;">
    <h2>User Management</h2>

    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $_SESSION['flash_message']; ?>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
    <?php endif; ?>

    <!-- User Form -->
    <div style="margin-bottom: 30px;">
        <h4 style="margin-bottom: 15px;"><?php echo $edit_mode ? 'Edit User' : 'Add New User'; ?></h4>
        <form method="POST">
            <?php if($edit_mode): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo $edit_mode ? htmlspecialchars($edit_data['full_name']) : ''; ?>" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" value="<?php echo $edit_mode ? htmlspecialchars($edit_data['username']) : ''; ?>" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo $edit_mode ? htmlspecialchars($edit_data['email']) : ''; ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" class="form-control">
                            <option value="staff" <?php echo ($edit_mode && $edit_data['role'] == 'staff') ? 'selected' : ''; ?>>Staff</option>
                            <option value="admin" <?php echo ($edit_mode && $edit_data['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="supplier" <?php echo ($edit_mode && $edit_data['role'] == 'supplier') ? 'selected' : ''; ?>>Supplier</option>
                        </select>
                    </div>
                </div>
            </div>

            <?php if(!$edit_mode): ?>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required placeholder="Enter login password">
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="mt-3">
                <button type="submit" class="btn btn-<?php echo $edit_mode ? 'warning' : 'primary'; ?> fw-bold px-4">
                    <?php echo $edit_mode ? 'Update User' : 'Create User'; ?>
                </button>
                <?php if($edit_mode): ?>
                    <a href="users.php" class="btn btn-secondary ms-2">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <hr>

    <!-- PENDING APPROVALS -->
    <?php if (count($pending_users) > 0): ?>
    <div class="alert alert-warning mt-4">
        <h4><i class="fas fa-clock"></i> Pending Approvals</h4>
        <table class="table table-bordered bg-white mt-2">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending_users as $u): ?>
                <tr>
                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo strtoupper($u['role']); ?></td>
                    <td>
                        <a href="users.php?action=approve&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-success">Approve</a>
                        <a href="users.php?action=reject&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-danger">Reject</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- EXISTING USERS -->
    <h4 class="mt-4 mb-3">All Users</h4>
    <table class="table table-hover align-middle">
        <thead class="bg-light">
            <tr>
                <th>Full Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Status</th>
                <th style="width: 250px;" class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($all_users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                <td>
                    <?php echo htmlspecialchars($u['username']); ?>
                    <?php if(!empty($u['email'])): ?>
                        <br><small class="text-muted"><?php echo htmlspecialchars($u['email']); ?></small>
                    <?php endif; ?>
                </td>
                <td>
                    <?php 
                        $badge = 'secondary';
                        if($u['role'] == 'admin') $badge = 'danger';
                        if($u['role'] == 'staff') $badge = 'success';
                        if($u['role'] == 'supplier') $badge = 'info';
                    ?>
                    <span class="badge bg-<?php echo $badge; ?>"><?php echo strtoupper($u['role']); ?></span>
                </td>
                <td><?php echo ucfirst($u['status']); ?></td>
                <td class="text-end">
                    <a href="users.php?action=reset_password&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-warning" onclick="return confirm('Reset password to \'Ecoop123!\'?')" title="Reset Password">
                        <i class="fas fa-key"></i> Reset
                    </a>
                    <a href="users.php?edit=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <a href="users.php?action=delete&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')" title="Delete">
                        <i class="fas fa-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
