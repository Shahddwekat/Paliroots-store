<?php
/**
 * Lists every photo/video the site uses and says which ones are missing.
 *   php database/check_media.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/catalog.php';

$files = [];

// 1) everything in the product catalog
foreach (catalog_products() as $p) {
    foreach ($p['media'] as $f) $files[$f] = true;
}
foreach (catalog_collections() as $c) $files[$c['cover']] = true;

// 2) paths written directly in pages, styles and scripts
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    $path = $file->getPathname();
    if (preg_match('#[\\\\/](vendor|\.git|uploads)[\\\\/]#', $path)) continue;
    if (!preg_match('/\.(php|css|js)$/', $path)) continue;
    preg_match_all('#(?:webprojectphotos|pic|updates_videos)/[^"\'\s()<>\\\\]+\.(?:webp|jpe?g|png|gif|mp4|webm|mov)#i', file_get_contents($path), $m);
    foreach ($m[0] as $f) $files[$f] = true;
}

$files = array_keys($files);
sort($files, SORT_NATURAL | SORT_FLAG_CASE);

$missing = array_values(array_filter($files, fn($f) => !is_file(APP_ROOT . '/' . $f)));

echo count($files) . " media files used, " . (count($files) - count($missing)) . " found, " . count($missing) . " missing.\n";
if ($missing) {
    echo "\nMissing:\n";
    foreach ($missing as $f) echo "  $f\n";
    $hidden = array_filter(catalog_products(), fn($p) => !$p['has_photo']);
    if ($hidden) {
        echo "\nHidden from the shop until their main photo is added:\n";
        foreach ($hidden as $p) echo "  {$p['name']}\n";
    }
    exit(1);
}
echo "All good!\n";
