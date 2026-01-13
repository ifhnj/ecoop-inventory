<?php
echo "Searching for 'ibdata1' (MySQL Data) in common locations...\n";

$drives = ['C:\\'];
$candidates = [];

foreach ($drives as $drive) {
    // Get top level directories
    $dirs = glob($drive . '*', GLOB_ONLYDIR);
    foreach ($dirs as $dir) {
        $check = $dir . '\mysql\data\ibdata1';
        if (file_exists($check)) {
            echo "[FOUND] $check\n";
            $candidates[] = $check;
        }
        
        // Also check one level deeper for "xampp*" like folders
        if (stripos($dir, 'xampp') !== false) {
             $subdirs = glob($dir . '\*', GLOB_ONLYDIR);
             foreach($subdirs as $sub) {
                  $checkSub = $sub . '\mysql\data\ibdata1';
                  if (file_exists($checkSub)) {
                      echo "[FOUND] $checkSub\n";
                       $candidates[] = $checkSub;
                  }
             }
        }
    }
}

if (empty($candidates)) {
    echo "[RESULT] No database files found in standard locations.\n";
} else {
    echo "[RESULT] Potential backups found!\n";
}
?>
