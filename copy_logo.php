<?php
$source = "C:/Users/System Manager/.gemini/antigravity/brain/8a8421b1-ee13-42b6-9137-cd17db0b953b/uploaded_image_1766840419768.jpg";
$dest = "c:/ecoop-inventory/assets/img/logo.jpg";

if (!file_exists($source)) {
    die("Source not found: $source");
}

if (copy($source, $dest)) {
    echo "SUCCESS: Log copied to $dest";
} else {
    echo "ERROR: Failed to copy.";
    print_r(error_get_last());
}
?>
