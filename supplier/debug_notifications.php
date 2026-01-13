<?php
require_once __DIR__ . '/../includes/header.php';

if (!isset($_SESSION['user_id'])) die("Login required");

$user_id = $_SESSION['user_id'];
$supplier_id = $pdo->query("SELECT id FROM suppliers WHERE user_id = $user_id")->fetchColumn();

echo "<h1>Debug Notifications</h1>";
echo "User ID: $user_id | Supplier ID: $supplier_id<br><br>";

$notifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$notifs->execute([$user_id]);
$all = $notifs->fetchAll();

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Message</th><th>Extracted Ref</th><th>Target Exists?</th><th>Action</th></tr>";

foreach ($all as $n) {
    echo "<tr>";
    echo "<td>{$n['id']}</td>";
    echo "<td>" . htmlspecialchars($n['message']) . "</td>";
    
    // Logic from notifications.php
    $ref = 'N/A';
    $exists = '-';
    $link = '#';
    
    if (preg_match('/(PO-\d+-\d+)/', $n['message'], $matches)) {
        $ref = $matches[1];
        
        // Check existence
        $chk = $pdo->prepare("SELECT count(*) FROM transactions WHERE reference_no = ? AND supplier_id = ?");
        $chk->execute([$ref, $supplier_id]);
        $count = $chk->fetchColumn();
        
        if ($count > 0) {
            $exists = "<strong style='color:green'>YES</strong>";
            $link = "view_order.php?ref=$ref";
        } else {
            $exists = "<strong style='color:red'>NO (Access Denied / Missing)</strong>";
            
            // Check if it exists for ANY supplier
            $any = $pdo->prepare("SELECT supplier_id FROM transactions WHERE reference_no = ?");
            $any->execute([$ref]);
            $owner = $any->fetchColumn();
            if ($owner) {
                $exists .= "<br>(Belongs to Supplier ID $owner)";
            } else {
                $exists .= "<br>(Deleted from DB)";
            }
            $link = "view_order.php?ref=$ref";
        }
    } else {
        // Detect Nametag?
        if (stripos($n['message'], 'Nametag') !== false) {
             $ref = "(Nametag?)";
             $exists = "No View Logic";
        }
    }
    
    echo "<td>$ref</td>";
    echo "<td>$exists</td>";
    echo "<td><a href='$link'>Test Link</a></td>";
    echo "</tr>";
}
echo "</table>";
?>
