<?php
// update_room_pentadbir.php
require 'config/database.php';

$raw_input = <<<EOD
1 BASIR BIN IBRAHIM 41 KOSIM BIN SEMAN
2 ASLINA BINTI JAAFAR 42 LAU YUN ZHEN
3 AMLY BIN ABU BAKAR 43 LIM SEAU THENG
4 ABDULLAH BIN ABD. RASIP 44 MASHITA BT SABJAN
5 JAMALUDDIN BIN MISKIN 45 MASLIZA HANIM BT ZAINUDIN
6 SITI KATIJAH BT  MUHAMAD 46 MASNORLEANA BT RAMLEE
7 SITI RADZIANA  BINTI YOP 47 MAZRINA HANI BT SAHAT
8 NORAINI BT HARON 48 MISLIAH BT MOHD  NOROK
9 NIK SURIYATI MARLENI BINTI NIK MUHAMMAD 49 MOHAMMAD BUKHARI BIN BADROL HISHAM
10 ZULKAFFLE BIN OTHMAN
EOD;

// Extract IDs
preg_match_all('/\b(\d+)\b/', $raw_input, $matches);
$ids = $matches[1];

if (empty($ids)) {
    die("No IDs found.");
}

$id_list = implode(',', $ids); // Safe since they are digits from regex

try {
    // Update the room for these IDs
    $sql = "UPDATE teachers SET room_name = 'Bilik Pentadbir' WHERE id IN ($id_list)";
    $count = $pdo->exec($sql);
    
    echo "<h1>✅ SUCCESS</h1>";
    echo "<p>Moved <strong>$count</strong> teachers to 'Bilik Pentadbir'.</p>";
    echo "<p>IDs: " . implode(', ', $ids) . "</p>";
    echo "<a href='photostat/index.php'>Go to Photostat Dashboard</a>";

} catch (Exception $e) {
    echo "<h1>❌ ERROR</h1>";
    echo $e->getMessage();
}
?>
