<?php
// main entry point

// --- security headers (csp + anti-scraping) ---
// content security policy: restrict what can load and who can embed
header("Content-Security-Policy: "
    . "default-src 'self'; "
    . "script-src 'self' 'unsafe-inline'; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src https://fonts.gstatic.com; "
    . "img-src 'self' https://flagcdn.com data:; "
    . "connect-src 'self'; "
    . "frame-ancestors 'none'; "
    . "base-uri 'self'; "
    . "form-action 'none';"
);

// prevent iframe embedding
header("X-Frame-Options: DENY");

// prevent mime-type sniffing
header("X-Content-Type-Options: nosniff");

// don't leak referrer data
header("Referrer-Policy: no-referrer");

// restrict browser features
header("Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=(), browsing-topics=()");

// tell ai crawlers and archivers to go away
header("X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate");
$titles = [
    "site is UP!",
    "we good",
    "hi :3",
    "hungry yet?",
    "welcome"
];
$random_title = $titles[array_rand($titles)];

// --- server-side ip detection (works behind cloudflare + anubis) ---
// cloudflare headers are the most reliable source
$ip = $_SERVER['HTTP_CF_CONNECTING_IP']
    ?? $_SERVER['HTTP_X_FORWARDED_FOR']
    ?? $_SERVER['HTTP_X_REAL_IP']
    ?? $_SERVER['REMOTE_ADDR']
    ?? '';

// strip multiple IPs
if (strpos($ip, ',') !== false) {
    $ip = trim(explode(',', $ip)[0]);
}

// cloudflare provides country code directly
$country_code = $_SERVER['HTTP_CF_IPCOUNTRY'] ?? '';

// try to get city from cloudflare headers
$city = $_SERVER['HTTP_CF_IPCITY'] ?? '';
if ($city) $city = urldecode($city);

// helper: fetch url with file_get_contents + curl fallback
function geo_fetch($url) {
    $ctx = stream_context_create(['http' => [
        'timeout' => 5,
        'ignore_errors' => true,
        'header' => "User-Agent: Mozilla/5.0\r\n"
    ]]);
    $result = @file_get_contents($url, false, $ctx);
    if ($result !== false) return $result;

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
        curl_close($ch);
        if ($result !== false) return $result;
    }

    return false;
}

// if no cloudflare city header, try server-side geo lookup
if (empty($country_code) || empty($city)) {
    $lookup_ip = $ip;

    // for localhost, get public ip first
    $is_private = empty($ip) || $ip === '::1' || $ip === '127.0.0.1'
        || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;

    if ($is_private) {
        $public_ip = geo_fetch('https://api.ipify.org?format=text');
        if ($public_ip !== false) {
            $lookup_ip = trim($public_ip);
            if ($is_private) $ip = $lookup_ip;
        }
    }

    if (!empty($lookup_ip)) {
        // provider 1: geojs
        $geo_json = geo_fetch("https://get.geojs.io/v1/ip/geo/{$lookup_ip}.json");
        if ($geo_json !== false) {
            $geo = json_decode($geo_json, true);
            if ($geo) {
                if (empty($city)) $city = $geo['city'] ?? '';
                if (empty($country_code)) $country_code = $geo['country_code'] ?? '';
            }
        }

        // provider 2: ipwho.is (if city still empty)
        if (empty($city)) {
            $geo_json = geo_fetch("https://ipwho.is/{$lookup_ip}");
            if ($geo_json !== false) {
                $geo = json_decode($geo_json, true);
                if ($geo && ($geo['success'] ?? false)) {
                    if (empty($city)) $city = $geo['city'] ?? '';
                    if (empty($country_code)) $country_code = $geo['country_code'] ?? '';
                }
            }
        }

        // provider 3: ip-api.com (if city still empty)
        if (empty($city)) {
            $geo_json = geo_fetch("http://ip-api.com/json/{$lookup_ip}?fields=city,countryCode");
            if ($geo_json !== false) {
                $geo = json_decode($geo_json, true);
                if ($geo && ($geo['status'] ?? '') === 'success') {
                    if (empty($city)) $city = $geo['city'] ?? '';
                    if (empty($country_code)) $country_code = $geo['countryCode'] ?? '';
                }
            }
        }
    }
}

// prepare data for inline injection (no ajax needed)
$ip_data = json_encode([
    'ip' => $ip ?: '-',
    'city' => strtolower($city ?: ''),
    'country_code' => strtolower($country_code ?: ''),
]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $random_title; ?></title>
    <meta name="description" content="random site (not worth your time)">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate">

    <!-- link to our newly refactored glassmorphism css -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- modern typography from google fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>

    <div class="main-container">
        <!-- headings -->
        <h1><?php echo $random_title; ?></h1>
        <div class="subtitle">you've entered xea/kira's site</div>

        <!-- featured image -->
        <img src="assets/images/party.gif" alt="catPARTY" class="hero-image">

        <!-- paragraph description -->
        <p class="description">
            this is a dummy landing page! <br> feel free to leave whenever you want
        </p>

        <!-- network info dashboard -->
        <div class="network-info">
            <div class="info-row">
                <span class="info-label">current time</span>
                <span class="info-value" id="current-time">loading...</span>
            </div>
            <div class="info-row">
                <span class="info-label">your ip address</span>
                <span class="info-value" id="user-ip">scanning...</span>
            </div>
            <div class="info-row">
                <span class="info-label">location</span>
                <span class="info-value">
                    <span id="user-location">detecting...</span>
                    <img src="" alt="flag" id="user-flag" class="flag" style="display: none;">
                </span>
            </div>

            <!-- live status indicator -->
            <div class="status-badge" id="ping-badge" style="margin: 0; align-self: center;">
                <div class="status-dot"></div>
                <span id="ping-status-text">200 ok: </span><span id="server-ping"
                    style="font-weight: bold; margin-left: 4px;">--</span>&nbsp;ms
            </div>
        </div>

        <!-- deployment logos -->
        <div class="deployment-section">
            <div class="logos">
                <a href="https://nevacloud.com/vps-murah/" target="_blank" rel="noopener noreferrer">
                    <img src="assets/images/logo-nevacloud.svg" alt="nevacloud">
                </a>
                <a href="https://www.hostinger.com/id/domain-murah" target="_blank" rel="noopener noreferrer">
                    <img src="assets/images/logo-hostinger.svg" alt="hostinger">
                </a>
                <a href="https://dash.cloudflare.com/" target="_blank" rel="noopener noreferrer">
                    <img src="assets/images/logo-cloudflare.svg" alt="cloudflare">
                </a>
            </div>
        </div>
    </div>

    <!-- client-side script for dynamic values -->
    <script>
        // --- feature 1: update time ---
        // uses browser's own timezone detection (no api needed)
        const browserTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;

        function updateTime() {
            const now = new Date();
            const options = {
                hour: '2-digit', minute: '2-digit', second: '2-digit',
                hour12: false,
                timeZone: browserTimezone
            };
            document.getElementById('current-time').innerText = now.toLocaleTimeString('en-US', options).toLowerCase();
        }

        setInterval(updateTime, 1000);
        updateTime();

        // --- feature 2: apply ip data (injected server-side, no ajax) ---
        const ipData = <?php echo $ip_data; ?>;

        document.getElementById('user-ip').innerText = ipData.ip;

        // use server-side city if available, otherwise extract from browser timezone
        // e.g. "Asia/Jakarta" -> "jakarta", "America/New_York" -> "new york"
        let cityName = ipData.city;
        if (!cityName && browserTimezone) {
            cityName = browserTimezone.split('/').pop().replace(/_/g, ' ').toLowerCase();
        }
        document.getElementById('user-location').innerText = cityName || '-';

        if (ipData.country_code && ipData.country_code !== '') {
            const flagImg = document.getElementById('user-flag');
            flagImg.src = `https://flagcdn.com/w20/${ipData.country_code}.png`;
            flagImg.style.display = 'inline-block';
        }

        // --- feature 3: live ping measurement ---
        // pings a static asset to avoid anubis/cloudflare challenge interception
        function measurePing() {
            const start = performance.now();
            // ping the css file (static asset, won't be intercepted by anubis)
            fetch('assets/css/style.css?t=' + Date.now(), {
                cache: 'no-store',
                method: 'HEAD'
            })
                .then(response => {
                    if (!response.ok) throw new Error("status " + response.status);
                    const end = performance.now();
                    const pingTime = Math.round(end - start);
                    const badge = document.getElementById('ping-badge');
                    const statusText = document.getElementById('ping-status-text');

                    document.getElementById('server-ping').innerText = pingTime;

                    if (pingTime < 300) {
                        badge.className = 'status-badge';
                        statusText.innerText = '200 ok: ';
                    } else {
                        badge.className = 'status-badge status-warning';
                        statusText.innerText = '200 ok (slow): ';
                    }
                })
                .catch(error => {
                    console.error("ping error: ", error);
                    const badge = document.getElementById('ping-badge');
                    badge.className = 'status-badge status-error';
                    document.getElementById('ping-status-text').innerText = 'error: ';
                    document.getElementById('server-ping').innerText = 'offline';
                });
        }

        // run initial ping, then set interval for every 2s
        measurePing();
        setInterval(measurePing, 2000);
    </script>
</body>

</html>