<?php
// Simple helper to fetch a fuller Indonesia locations JSON into data/locations.json
// Usage (on your dev machine):
// php scripts/fetch_indonesia_locations.php
// It tries a default GitHub raw URL but you can override via ?src=...

$defaultUrl = 'https://raw.githubusercontent.com/azharimm/indonesia-region/master/indonesia.json';
$src = isset($argv[1]) ? $argv[1] : (isset($_GET['src']) ? $_GET['src'] : $defaultUrl);
$target = __DIR__ . '/../data/locations.json';

echo "Fetching locations from: $src\n";
$opts = array('http' => array('method' => 'GET', 'timeout' => 30));
$context = stream_context_create($opts);

$content = @file_get_contents($src, false, $context);
if ($content === false) {
    echo "Failed to download from $src.\n";
    echo "You can manually download a locations JSON and place it at data/locations.json.\n";
    exit(1);
}

// Basic validation: must be JSON and contain provinces or array
$parsed = json_decode($content, true);
if (!is_array($parsed)) {
    echo "Downloaded content is not valid JSON. Aborting.\n";
    exit(1);
}

// Save
if (@file_put_contents($target, json_encode($parsed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
    echo "Failed to write to $target. Check permissions.\n";
    exit(1);
}

echo "Saved locations to $target\n";
exit(0);
