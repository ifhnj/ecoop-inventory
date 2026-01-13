<?php
// Force copy with extensive error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

$source = 'C:/Users/System Manager/.gemini/antigravity/brain/8a8421b1-ee13-42b6-9137-cd17db0b953b/uploaded_image_1766840419768.jpg';
$dest_dir = 'c:/ecoop-inventory/assets/img';
$dest = $dest_dir . '/logo.jpg';

if (!is_dir($dest_dir)) {
    mkdir($dest_dir, 0777, true);
    echo "Created directory: $dest_dir\n";
}

if (!file_exists($source)) {
    echo "Source file missing: $source\n";
    // List source dir to see what's there
    echo "Listing source dir:\n";
    print_r(scandir(dirname($source)));
} else {
    if (copy($source, $dest)) {
        echo "SUCCESS: Copied to $dest\n";
        echo "Size: " . filesize($dest) . " bytes\n";
    } else {
        echo "ERROR: Failed to copy.\n";
        print_r(error_get_last());
    }
}
?>
