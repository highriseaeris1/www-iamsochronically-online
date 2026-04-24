<?php
// server-side geo proxy (legacy — kept for compatibility)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, no-store, must-revalidate');

// --- helpers ---
function fetch_url($url) {
    $ctx = stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
    $result = @file_get_contents($url, false, $ctx);
    if ($result !== false) return $result;

    if (!function_exists('curl_init')) return false;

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

    return ($result !== false && empty($err)) ? $result : false;
}

function get_client_ip() {
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($headers as $h) {
        if (empty($_SERVER[$h])) continue;
        return trim(explode(',', $_SERVER[$h])[0]);
    }
    return '';
}

function is_private_ip($ip) {
    if (empty($ip) || $ip === '::1' || $ip === '127.0.0.1') return true;
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
}

function make_response($ip, $city = '', $country = '', $code = '', $tz = '') {
    return json_encode([
        'ip' => $ip ?: '-',
        'city' => $city,
        'country' => $country,
        'country_code' => $code,
        'timezone' => $tz,
        'success' => true
    ]);
}

function try_geojs($ip) {
    $raw = fetch_url("https://get.geojs.io/v1/ip/geo/{$ip}.json");
    if ($raw === false) return null;

    $geo = json_decode($raw, true);
    if (!$geo || !isset($geo['ip'])) return null;

    return make_response($geo['ip'], $geo['city'] ?? '', $geo['country'] ?? '', $geo['country_code'] ?? '', $geo['timezone'] ?? '');
}

function try_ipwhois($ip) {
    $raw = fetch_url("https://ipwho.is/{$ip}");
    if ($raw === false) return null;

    $geo = json_decode($raw, true);
    if (!$geo || empty($geo['success'])) return null;

    return make_response($geo['ip'] ?? $ip, $geo['city'] ?? '', $geo['country'] ?? '', $geo['country_code'] ?? '', $geo['timezone']['id'] ?? '');
}

// --- main ---
$ip = get_client_ip();

if (is_private_ip($ip)) {
    $public = fetch_url('https://api.ipify.org?format=text');
    if ($public !== false) $ip = trim($public);
}

$result = try_geojs($ip) ?? try_ipwhois($ip) ?? make_response($ip);
echo $result;
