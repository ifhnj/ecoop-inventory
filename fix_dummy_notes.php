<?php
// fix_dummy_notes.php
require_once 'config/database.php';

try {
    echo "<h2>✨ Polishing Transaction Notes...</h2>";
    
    // Notes to cycle through
    $real_notes = [
        'Pembelian Buku & Alat Tulis',
        'Set Kelengkapan Sekolah',
        'Bayaran Yuran Koperasi',
        'Pembelian Set Tingkatan 4',
        'Pembelian Set Tingkatan 1',
        'Belian Barang Runcit',
        'Cenderahati & Sijil',
        'Pembelian Tshirt Sukan',
        'Buku Latihan & Kertas A4',
        'Alat Tulis & Geometri'
    ];
    
    // Find IDs to update
    $sql = "SELECT id FROM transactions WHERE notes LIKE '%Dummy%' OR notes LIKE '%Retro%'";
    $ids = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    
    $count = 0;
    $stmt = $pdo->prepare("UPDATE transactions SET notes = ? WHERE id = ?");
    
    foreach ($ids as $id) {
        $new_note = $real_notes[array_rand($real_notes)];
        $stmt->execute([$new_note, $id]);
        $count++;
    }
    
    echo "<h3>✅ Updated $count transactions with realistic notes!</h3>";
    echo "<p>No more 'Dummy' or 'Retro' labels.</p>";
    echo "<br><a href='transactions/index.php'>VIEW HISTORY</a>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
