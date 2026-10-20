<?php
// Cleanup script - deletes everything except project.zip
function deleteAll($dir, $keep = []) {
    if (!is_dir($dir)) return;
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        // Skip kept files in root
        if ($dir === __DIR__ && in_array($item, $keep)) continue;
        if (is_dir($path)) {
            deleteAll($path, []);
            @rmdir($path);
        } else {
            @unlink($path);
        }
    }
}

$keep = ['project.zip', 'cleanup.php'];
deleteAll(__DIR__, $keep);

// List remaining files
echo "<h2>✅ Done! Remaining files:</h2><ul>";
foreach (scandir(__DIR__) as $f) {
    if ($f !== '.' && $f !== '..') {
        echo "<li>" . htmlspecialchars($f) . " (" . number_format(filesize(__DIR__.'/'.$f)) . " bytes)</li>";
    }
}
echo "</ul>";
echo "<p><a href='cleanup.php?selfdelete=1'>Delete this cleanup script too</a></p>";

if (isset($_GET['selfdelete'])) {
    @unlink(__FILE__);
    echo "<p>✅ cleanup.php deleted!</p>";
}
?>
