<?php
// cleanup_sets.php
require_once 'config/database.php';

try {
    echo "<h2>🧹 Cleaning Up Old Sets...</h2>";
    
    // We want to DELETE sets that use the old "Stream" names for F4/F5
    // Names to kill: "Sains Tulen", "Prinsip Akaun", "Seni Visual"
    // BUT we must keep F1-F3 which use "Aliran Muzik/Seni" if the user wants those?
    // User said: "untuk form 4 ngan form 5, set mengikut kelas... tinggalkan yang set ada nama kelas sekali tu je"
    // So F1-3 are safe. We specifically target the F4/F5 old ones.
    
    $patterns = [
        '%Ting. 4%Sains Tulen%', 
        '%Ting. 4%Prinsip Akaun%', 
        '%Ting. 4%Seni Visual%',
        '%Ting. 5%Sains Tulen%', 
        '%Ting. 5%Prinsip Akaun%', 
        '%Ting. 5%Seni Visual%'
    ];

    $count = 0;
    foreach ($patterns as $pat) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE name LIKE ?");
        $stmt->execute([$pat]);
        $count += $stmt->rowCount();
    }

    echo "<h3>✅ Deleted $count old items.</h3>";
    echo "Removed obsolete sets (Sains Tulen, Prinsip Akaun, Seni Visual).<br>";
    echo "Now only Class-based sets (STA, STB, K1...) should remain for Upper Forms.<br>";
    echo "<br><a href='transactions/stock_out.php'>Check POS Again</a>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
