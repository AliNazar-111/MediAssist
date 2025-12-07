<?php
// Script to create necessary directories for uploads

// Define directories to create
$directories = [
    'uploads',
    'uploads/articles',
    'uploads/avatars'
];

// Create each directory if it doesn't exist
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        if (mkdir($dir, 0777, true)) {
            echo "Created directory: $dir<br>";
        } else {
            echo "Failed to create directory: $dir<br>";
        }
    } else {
        echo "Directory already exists: $dir<br>";
    }
}

// Create index.php files in each directory to prevent directory listing
foreach ($directories as $dir) {
    $index_file = "$dir/index.php";
    if (!file_exists($index_file)) {
        $content = "<?php\n// Prevent directory listing\nheader(\"HTTP/1.0 403 Forbidden\");\nexit;\n?>";
        if (file_put_contents($index_file, $content)) {
            echo "Created protection file: $index_file<br>";
        } else {
            echo "Failed to create protection file: $index_file<br>";
        }
    }
}

// Create a test image to verify permissions
$test_image_path = 'uploads/articles/test_image.jpg';
if (!file_exists($test_image_path)) {
    // Create a simple 1x1 pixel black JPEG
    $im = imagecreatetruecolor(1, 1);
    if (imagejpeg($im, $test_image_path)) {
        echo "Created test image successfully. Directory permissions appear correct.<br>";
    } else {
        echo "Failed to create test image. Check directory permissions.<br>";
    }
    imagedestroy($im);
}

echo "<p>Setup complete. You can now <a href='index.php'>return to the homepage</a>.</p>";
?>
