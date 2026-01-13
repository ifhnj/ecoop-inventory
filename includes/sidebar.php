<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'staff';
?>
<div class="sidebar">
    <div class="sidebar-header">
        <?php $base_url = ($_SERVER['HTTP_HOST'] == 'localhost') ? '/ecoop-inventory' : ''; ?>
        <img src="<?php echo $base_url; ?>/assets/img/logo.jpeg?v=<?php echo time(); ?>" alt="Logo" style="width: 50px; height: auto; margin-right: 10px;">
        <div>
            <h2 style="margin:0; line-height:1.2;">E-COOP</h2>
            <span style="font-size: 0.75rem; letter-spacing: 1px; color: #EDC001; text-transform: uppercase; font-weight: 600; display: block; margin-top: 4px;">
                <?php echo $role; ?>
            </span>
        </div>
    </div>
    
    <ul class="nav-links">
        <?php if ($role == 'admin'): ?>
            <li><a href="<?php echo $base_url; ?>/admin/dashboard.php" class="<?php echo ($current_page == 'dashboard.php' || $current_page == 'dashboard_new.php') && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Admin Dashboard</a></li>
        <?php elseif ($role == 'staff'): ?>
            <li><a href="<?php echo $base_url; ?>/dashboard/index.php" class="<?php echo $current_page == 'index.php' && dirname($_SERVER['PHP_SELF']) == '/ecoop-inventory/dashboard' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <?php endif; ?>
        
        <!-- SUPPLIER ROLE -->
        <?php if ($role == 'supplier'): ?>
            <li><a href="<?php echo $base_url; ?>/supplier/dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="<?php echo $base_url; ?>/supplier/history.php"><i class="fas fa-history"></i> Supply History</a></li>
            <li><a href="<?php echo $base_url; ?>/supplier/orders.php"><i class="fas fa-file-invoice"></i> Incoming Orders (PO)</a></li>

            <li><a href="<?php echo $base_url; ?>/supplier/notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
        <?php endif; ?>

        <!-- STAFF & ADMIN (Common) -->
        <?php if (in_array($role, ['admin', 'staff'])): ?>
            <li><a href="<?php echo $base_url; ?>/inventory/index.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/inventory/') !== false ? 'active' : ''; ?>"><i class="fas fa-boxes"></i> Inventory</a></li>
            <!-- Order Management Dropdown -->
            <?php 
                $is_orders_active = strpos($_SERVER['REQUEST_URI'], 'orders.php') !== false || 
                                    strpos($_SERVER['REQUEST_URI'], 'stock_in.php') !== false || 
                                    strpos($_SERVER['REQUEST_URI'], 'return_stock.php') !== false ||
                                    strpos($_SERVER['REQUEST_URI'], '/nametag/') !== false;
            ?>
            <li class="nav-item <?php echo $is_orders_active ? 'open' : ''; ?>">
                <a class="nav-toggle <?php echo $is_orders_active ? 'active' : ''; ?>" onclick="this.parentElement.classList.toggle('open')">
                    <div style="display:flex; align-items:center;">
                        <i class="fas fa-truck-loading"></i> Order Management
                    </div>
                </a>
                <ul class="submenu">
                    <li>
                        <a href="<?php echo $base_url; ?>/transactions/orders.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], 'orders.php') !== false || strpos($_SERVER['REQUEST_URI'], 'stock_in.php') !== false ? 'active' : ''; ?>">
                            <i class="fas fa-cart-plus"></i> Purchase Order
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $base_url; ?>/nametag/index.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/nametag/') !== false ? 'active' : ''; ?>">
                            <i class="fas fa-id-badge"></i> Nametag Orders
                        </a>
                    </li>
                </ul>
            </li>
            <li><a href="<?php echo $base_url; ?>/transactions/stock_out.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], 'stock_out.php') !== false ? 'active' : ''; ?>"><i class="fas fa-cash-register"></i> Point of Sale</a></li>

            <!-- HUTANG FOTOSTAT -->
            <li><a href="<?php echo $base_url; ?>/photostat/index.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/photostat/') !== false ? 'active' : ''; ?>"><i class="fas fa-print"></i> Teacher Photostat Debt</a></li>
            
            <!-- DAILY CLOSING -->
            <li><a href="<?php echo $base_url; ?>/daily_closing/index.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/daily_closing/') !== false ? 'active' : ''; ?>"><i class="fas fa-store-slash"></i> Daily Closing (Report)</a></li>
            
            <!-- HISTORY -->
            <li><a href="<?php echo $base_url; ?>/transactions/index.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/transactions/index.php') !== false ? 'active' : ''; ?>"><i class="fas fa-history"></i> History</a></li>
        <?php endif; ?>

        <!-- ADMIN ONLY -->
        <?php if ($role == 'admin'): ?>
            <li class="section-title" style="color:#aaa; font-size:0.8rem; padding:10px 0 5px 20px;">ADMIN</li>
            <li><a href="<?php echo $base_url; ?>/admin/users.php"><i class="fas fa-user-shield"></i> User Management</a></li>
            <li><a href="<?php echo $base_url; ?>/reports/index.php"><i class="fas fa-chart-pie"></i> Reports</a></li>
        <?php endif; ?>

        <li>
            <a href="<?php echo $base_url; ?>/auth/logout.php" style="color: #ffcccc;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</div>
