<?php
// server-side proxy to fetch visitor ip info
// avoids adblockers and cors issues since the request is server-to-server
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, no-store, must-revalidate');

// helper: fetch url content with fallback methods
function fetch_url($url) {
    // try file_get_contents first
    $ctx = stream_context_create(['http' => [
        'timeout' => 5,
        'ignore_errors' => true,
        'header' => "User-Agent: Mozilla/5.0\r\n"
    ]]);
    $result = @file_get_contents($url, false, $ctx);
    if ($result !== false) return $result;

    // fallback to curl
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0',
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        $result = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($result !== false && empty($err)) return $result;
    }

    return false;
}

// get the real client ip
$ip = '';
$headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
foreach ($headers as $h) {
    if (!empty($_SERVER[$h])) {
        $ip = trim(explode(',', $_SERVER[$h])[0]);
        break;
    }
}

// detect localhost/private ip
$is_private = empty($ip) || $ip === '::1' || $ip === '127.0.0.1'
    || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;

if ($is_private) {
    $public_ip = fetch_url('https://api.ipify.org?format=text');
    if ($public_ip !== false) {
        $ip = trim($public_ip);
    }
}

// try geojs first
$geo_json = fetch_url("https://get.geojs.io/v1/ip/geo/{$ip}.json");
if ($geo_json !== false) {
    $geo = json_decode($geo_json, true);
    if ($geo && isset($geo['ip'])) {
        echo json_encode([
            'ip' => $geo['ip'],
            'city' => $geo['city'] ?? '',
            'country' => $geo['country'] ?? '',
            'country_code' => $geo['country_code'] ?? '',
            'timezone' => $geo['timezone'] ?? '',
            'success' => true
        ]);
        exit;
    }
}

// fallback: ipwho.is
$geo_json = fetch_url("https://ipwho.is/{$ip}");
if ($geo_json !== false) {
    $geo = json_decode($geo_json, true);
    if ($geo && ($geo['success'] ?? false)) {
        echo json_encode([
            'ip' => $geo['ip'] ?? $ip,
            'city' => $geo['city'] ?? '',
            'country' => $geo['country'] ?? '',
            'country_code' => $geo['country_code'] ?? '',
            'timezone' => $geo['timezone']['id'] ?? '',
            'success' => true
        ]);
        exit;
    }
}

// last resort: return ip only
echo json_encode([
    'ip' => $ip ?: '-',
    'city' => '',
    'country' => '',
    'country_code' => '',
    'timezone' => '',
    'success' => true
]);
