<?php
// server-side proxy to fetch visitor ip info
// this avoids adblockers and cors issues since the request is made server-to-server
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// get the real client ip
$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';

// strip multiple IPs (take first one)
if (strpos($ip, ',') !== false) {
    $ip = trim(explode(',', $ip)[0]);
}

// for localhost/private IPs, try to get public IP from external service
$is_private = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;

if ($is_private || empty($ip)) {
    // fallback: ask an external service for the public ip
    $public_ip = @file_get_contents('https://api.ipify.org?format=text');
    if ($public_ip !== false) {
        $ip = trim($public_ip);
    }
}

// now fetch geo data for this ip
$geo_json = @file_get_contents("https://get.geojs.io/v1/ip/geo/{$ip}.json");

if ($geo_json === false) {
    // fallback provider
    $geo_json = @file_get_contents("https://ipwho.is/{$ip}");
    if ($geo_json !== false) {
        $geo = json_decode($geo_json, true);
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

    echo json_encode(['success' => false, 'ip' => $ip]);
    exit;
}

$geo = json_decode($geo_json, true);
echo json_encode([
    'ip' => $geo['ip'] ?? $ip,
    'city' => $geo['city'] ?? '',
    'country' => $geo['country'] ?? '',
    'country_code' => $geo['country_code'] ?? '',
    'timezone' => $geo['timezone'] ?? '',
    'success' => true
]);
