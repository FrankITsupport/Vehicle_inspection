<?php
// Simple fix for logo path issue
// This script can be run to update logo paths in all files

$files_to_fix = [
    'auth/login.php',
    'includes/header.php'
];

foreach ($files_to_fix as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $content = str_replace('src="images/logo.png"', 'src="../images/logo.png"', $content);
        $content = str_replace("src='images/logo.png'", "src='../images/logo.png'", $content);
        file_put_contents($file, $content);
        echo "Fixed logo path in: $file\n";
    }
}

echo "Logo path fixes applied!\n";
?>