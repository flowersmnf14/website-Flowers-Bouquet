<?php
// Simple proxy endpoint for locations JSON.
// Tries to fetch a remote locations JSON and falls back to the local `data/locations.json`.
// If remote fetch succeeds the file is cached to data/locations.json (best-effort).

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$local = __DIR__ . '/../data/locations.json';

// Default remote source (public repo). You may change this to another API or
// make it configurable via config.php or an environment variable.
$defaultRemote = 'https://raw.githubusercontent.com/azharimm/indonesia-region/master/indonesia.json';

// Allow overriding remote URL via `remote` query (optional) and forcing fetch via `force=1`.
$remoteUrl = isset($_GET['remote']) && filter_var($_GET['remote'], FILTER_VALIDATE_URL) ? $_GET['remote'] : $defaultRemote;
$forceRemote = isset($_GET['force']) && (string)$_GET['force'] === '1';

$payload = null;

// Try remote fetch if forced or local file missing
if ($forceRemote || !file_exists($local)) {
    // use curl if available
    if (function_exists('curl_init')) {
        $ch = curl_init($remoteUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        // set a simple UA to avoid some hosts rejecting the request
        curl_setopt($ch, CURLOPT_USERAGENT, 'Checkout-Locations-Proxy/1.0');
        $resp = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp !== false && $http >= 200 && $http < 300) {
            // validate JSON before using
            json_decode($resp);
            if (json_last_error() === JSON_ERROR_NONE) {
                // best-effort cache to local file
                @file_put_contents($local, $resp);
                $payload = $resp;
            }
        }
    } else {
        // try file_get_contents as fallback
        $ctx = stream_context_create(['http' => ['timeout' => 6, 'header' => "User-Agent: Checkout-Locations-Proxy/1.0\r\n"]]);
        $resp = @file_get_contents($remoteUrl, false, $ctx);
        if ($resp !== false) {
            json_decode($resp);
            if (json_last_error() === JSON_ERROR_NONE) {
                @file_put_contents($local, $resp);
                $payload = $resp;
            }
        }
    }
}

// If remote didn't work, try local file
if ($payload === null && file_exists($local)) {
    $payload = @file_get_contents($local);
}

if ($payload === null) {
    http_response_code(500);
    echo json_encode(['error' => 'Locations data unavailable. Please place a valid data/locations.json or enable remote fetch.']);
    exit;
}

// Output cached/remote/local payload
echo $payload;

// done
