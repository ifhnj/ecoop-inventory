<?php
// migrate_rooms.php
require_once 'config/database.php';

try {
    // Just map all old rooms to 'Bilik Guru Aster' for safety, user can change later
    // Or split them. Let's just update all 'Bilik Guru %' to 'Bilik Guru Aster' initially
    // except if they are effectively distinct.
    
    // User Instruction: "bilik guru tukar jadikan ada 2 sahaja, bilik guru Aster, Lily"
    // I made the PHP change. Now I should update DB data so it doesn't look weird.
    
    $pdo->query("UPDATE teachers SET room_name = 'Bilik Guru Aster' WHERE room_name LIKE 'Bilik Guru 1'");
    $pdo->query("UPDATE teachers SET room_name = 'Bilik Guru Lily' WHERE room_name LIKE 'Bilik Guru 2'");
    $pdo->query("UPDATE teachers SET room_name = 'Bilik Guru Aster' WHERE room_name LIKE 'Bilik Guru 3'");
    
    // Catch-all for others
    // $pdo->query("UPDATE teachers SET room_name = 'Bilik Guru Aster' WHERE room_name NOT IN ('Bilik Guru Aster', 'Bilik Guru Lily')");

    echo "<h3>✅ Teacher Rooms Updated</h3>";
    echo "Old 'Bilik Guru 1/3' -> Aster<br>";
    echo "Old 'Bilik Guru 2' -> Lily<br>";
    echo "<a href='photostat/manage_teachers.php'>See Teachers</a>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
