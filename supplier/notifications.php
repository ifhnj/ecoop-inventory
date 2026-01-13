<?php
// supplier/notifications.php
require_once __DIR__ . '/../includes/header.php';
if ($_SESSION['role'] !== 'supplier') redirect('../dashboard/index.php');
$user_id = $_SESSION['user_id'];

// Handle Actions
if (isset($_POST['mark_all_read'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id = ?")->execute([$user_id]);
    redirect('notifications.php'); // Refresh to show state
}

// Get all notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifs = $stmt->fetchAll();

$unread_count = 0;
foreach ($notifs as $n) if (!$n['is_read']) $unread_count++;
?>

<div class="header-title" style="padding: 0 30px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2><i class="fas fa-bell" style="color: #f59e0b;"></i> Notifications</h2>
        <p class="text-muted">Messages & Alerts from Koperasi Staff</p>
    </div>
    <?php if ($unread_count > 0): ?>
    <form method="POST">
        <button type="submit" name="mark_all_read" class="btn btn-outline-primary" style="border-radius: 20px;">
            <i class="fas fa-check-double"></i> Mark All as Read
        </button>
    </form>
    <?php endif; ?>
</div>

<div class="content-container" style="padding: 20px 30px; max-width: 1000px;">
    
    <?php if(empty($notifs)): ?>
        <div class="empty-state" style="text-align: center; padding: 50px; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
            <i class="fas fa-inbox fa-3x" style="color: #d1d5db; margin-bottom: 20px;"></i>
            <h4 style="color: #6b7280;">No Notifications Yet</h4>
            <p style="color: #9ca3af;">You're all caught up!</p>
        </div>
    <?php else: ?>
        <div class="notification-list" style="display: flex; flex-direction: column; gap: 15px;">
            <?php foreach($notifs as $n): ?>
                <?php 
                    $card_style = $n['is_read'] 
                        ? 'background: white; border-left: 4px solid #d1d5db; opacity: 0.8;' 
                        : 'background: white; border-left: 4px solid #10b981; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.15); transform: scale(1.01);';
                    
                    $icon_bg = $n['is_read'] ? '#f3f4f6' : '#ecfdf5';
                    $icon_color = $n['is_read'] ? '#9ca3af' : '#10b981';
                    $icon = $n['is_read'] ? 'fa-envelope-open' : 'fa-envelope';
                ?>
                <?php 
                    // Extract PO Ref logic
                    $link = '#';
                    if (preg_match('/(PO-\d+-\d+)/', $n['message'], $matches)) {
                        $link = 'view_order.php?ref=' . $matches[1];
                    }
                ?>
                <div class="notif-card" onclick="window.location='<?php echo $link; ?>'" style="cursor: pointer; padding: 20px; border-radius: 10px; display: flex; align-items: start; gap: 20px; transition: all 0.2s ease; <?php echo $card_style; ?>">
                    
                    <div class="icon-box" style="width: 45px; height: 45px; background: <?php echo $icon_bg; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas <?php echo $icon; ?>" style="color: <?php echo $icon_color; ?>; font-size: 1.2rem;"></i>
                    </div>

                    <div class="content" style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <h5 style="margin: 0; font-size: 1rem; font-weight: 600; color: #1f2937;">Staff Message</h5>
                            <span style="font-size: 0.8rem; color: #9ca3af;">
                                <i class="far fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($n['created_at'])); ?>
                            </span>
                        </div>
                        <p style="margin: 0; color: #4b5563; line-height: 1.5;"><?php echo htmlspecialchars($n['message']); ?></p>
                        
                        <?php if (!$n['is_read']): ?>
                            <span class="badge" style="background: #10b981; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.7rem; margin-top: 8px; display: inline-block;">NEW</span>
                        <?php endif; ?>
                        
                        <?php if($link !== '#'): ?>
                            <div style="margin-top: 10px;">
                                <span style="font-size: 0.85rem; color: #3b82f6; font-weight: 500;">View Order Details &rarr;</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
