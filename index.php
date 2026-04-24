<?php
// main entry point

// --- security headers ---
header("X-Frame-Options: DENY");
header("Referrer-Policy: no-referrer");
header("Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=(), browsing-topics=()");
header("X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate");

// --- page data ---
$titles = ["site is UP!", "we good", "hi :3", "hungry yet?", "welcome"];
$random_title = $titles[array_rand($titles)];

// --- read visitor ip from cloudflare/proxy headers ---
$ip = $_SERVER['HTTP_CF_CONNECTING_IP']
    ?? $_SERVER['HTTP_X_FORWARDED_FOR']
    ?? $_SERVER['HTTP_X_REAL_IP']
    ?? $_SERVER['REMOTE_ADDR']
    ?? '';

if (strpos($ip, ',') !== false) {
    $ip = trim(explode(',', $ip)[0]);
}

$country_code = strtolower($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '');
$has_flag = ($country_code && $country_code !== 'xx');

// --- inline asset helpers ---
function inline_img($path, $mime) {
    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $random_title ?></title>
    <meta name="description" content="random site (not worth your time)">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate">

    <style><?php include 'assets/css/style.css'; ?></style>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="main-container">
        <h1><?= $random_title ?></h1>
        <div class="subtitle">you've entered xea/kira's site</div>

        <img src="<?= inline_img('assets/images/party.gif', 'image/gif') ?>" alt="catPARTY" class="hero-image">

        <p class="description">
            this is a dummy landing page! <br> feel free to leave whenever you want
        </p>

        <div class="network-info">
            <div class="info-row">
                <span class="info-label">current time</span>
                <span class="info-value" id="current-time">loading...</span>
            </div>
            <div class="info-row">
                <span class="info-label">your ip address</span>
                <span class="info-value" id="user-ip"><?= htmlspecialchars($ip ?: 'scanning...') ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">location</span>
                <span class="info-value">
                    <span id="user-location">detecting...</span>
                    <?php if ($has_flag): ?>
                    <img src="https://flagcdn.com/w20/<?= $country_code ?>.png" alt="flag" class="flag">
                    <?php else: ?>
                    <img src="" alt="flag" id="user-flag" class="flag" style="display: none;">
                    <?php endif; ?>
                </span>
            </div>

            <div class="status-badge" id="ping-badge" style="margin: 0; align-self: center;">
                <div class="status-dot"></div>
                <span id="ping-status-text">200 ok: </span>
                <span id="server-ping" style="font-weight: bold; margin-left: 4px;">--</span>&nbsp;ms
            </div>
        </div>

        <div class="deployment-section">
            <div class="logos">
                <a href="https://nevacloud.com/vps-murah/" target="_blank" rel="noopener noreferrer">
                    <img src="<?= inline_img('assets/images/logo-nevacloud.svg', 'image/svg+xml') ?>" alt="nevacloud">
                </a>
                <a href="https://www.hostinger.com/id/domain-murah" target="_blank" rel="noopener noreferrer">
                    <img src="<?= inline_img('assets/images/logo-hostinger.svg', 'image/svg+xml') ?>" alt="hostinger">
                </a>
                <a href="https://dash.cloudflare.com/" target="_blank" rel="noopener noreferrer">
                    <img src="<?= inline_img('assets/images/logo-cloudflare.svg', 'image/svg+xml') ?>" alt="cloudflare">
                </a>
            </div>
        </div>
    </div>

    <script>
        // ===== helpers =====
        const $ = id => document.getElementById(id);

        function setPingStatus(cls, label, value) {
            $('ping-badge').className = 'status-badge' + (cls ? ' ' + cls : '');
            $('ping-status-text').innerText = label;
            $('server-ping').innerText = value;
        }

        // ===== feature 1: clock =====
        const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        const timeOpts = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: tz };

        function updateTime() {
            $('current-time').innerText = new Date().toLocaleTimeString('en-US', timeOpts).toLowerCase();
        }

        updateTime();
        setInterval(updateTime, 1000);

        // ===== feature 2: live ip + location =====
        let lastKnownIp = '';

        function applyGeoData(data) {
            if (data.ip) {
                $('user-ip').innerText = data.ip;
                lastKnownIp = data.ip;
            }
            if (data.city) $('user-location').innerText = data.city.toLowerCase();

            const flag = $('user-flag');
            if (!flag || !data.cc) return;
            flag.src = 'https://flagcdn.com/w20/' + data.cc.toLowerCase() + '.png';
            flag.style.display = 'inline-block';
        }

        function showGeoFailed() {
            if ($('user-location').innerText === 'detecting...') $('user-location').innerText = '-';
            if ($('user-ip').innerText === 'scanning...') $('user-ip').innerText = '-';
        }

        function parseGeoJs(d) { return { ip: d.ip, city: d.city, cc: d.country_code }; }
        function parseIpWhoIs(d) { return d.success ? { ip: d.ip, city: d.city, cc: d.country_code } : null; }
        function parseIpApiCo(d) { return !d.error ? { ip: d.ip, city: d.city, cc: d.country_code } : null; }
        function parseFreeIpApi(d) { return { ip: d.ipAddress, city: d.cityName, cc: d.countryCode }; }

        // all providers use https — http gets blocked as mixed content on mobile
        const geoProviders = [
            { url: 'https://get.geojs.io/v1/ip/geo.json', parse: parseGeoJs },
            { url: 'https://ipwho.is/', parse: parseIpWhoIs },
            { url: 'https://ipapi.co/json/', parse: parseIpApiCo },
            { url: 'https://freeipapi.com/api/json', parse: parseFreeIpApi }
        ];

        async function updateNetworkInfo() {
            for (const p of geoProviders) {
                try {
                    const r = await fetch(p.url, { cache: 'no-store' });
                    if (!r.ok) continue;
                    const raw = await r.json();
                    const data = p.parse(raw);
                    if (data && data.ip) { applyGeoData(data); return; }
                } catch (e) { continue; }
            }
            // last resort: derive city from browser timezone (e.g. Asia/Jakarta -> jakarta)
            const tzCity = tz.split('/').pop().replace(/_/g, ' ').toLowerCase();
            if (tzCity) $('user-location').innerText = tzCity;
        }

        updateNetworkInfo();
        setInterval(updateNetworkInfo, 10000);

        // ===== feature 3: ping =====
        function handlePingSuccess(start, headerTime) {
            const ms = Math.round(headerTime - start);
            const slow = ms >= 200;
            setPingStatus(slow ? 'status-warning' : '', slow ? '200 ok (slow): ' : '200 ok: ', ms);
        }

        function handlePingError(label) {
            setPingStatus('status-error', 'error: ', label);
        }

        function measurePing() {
            const xhr = new XMLHttpRequest();
            const start = performance.now();
            let headerTime = 0;

            xhr.timeout = 5000;

            xhr.onreadystatechange = function() {
                if (xhr.readyState === 2) headerTime = performance.now();
                if (xhr.readyState !== 4) return;

                const ok = (xhr.status === 200 || xhr.status === 204);
                if (ok && headerTime > 0) return handlePingSuccess(start, headerTime);
                if (xhr.status > 0) handlePingError('offline');
            };

            xhr.ontimeout = () => handlePingError('timeout');
            xhr.onerror = () => handlePingError('offline');

            xhr.open('GET', 'ping.php?t=' + Date.now(), true);
            xhr.send();
        }

        measurePing();
        setInterval(measurePing, 2000);

        // ===== feature 4: reconnection + network change detection =====
        function refreshAll() { updateNetworkInfo(); measurePing(); }

        window.addEventListener('online', refreshAll);
        window.addEventListener('offline', () => handlePingError('offline'));

        // detect wifi <-> cellular switches
        if (navigator.connection) {
            navigator.connection.addEventListener('change', refreshAll);
        }

        // refresh when user returns to tab (catches changes made while away)
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') refreshAll();
        });

        // ===== feature 5: disable copy/paste/right-click =====
        ['contextmenu', 'copy', 'cut', 'paste', 'selectstart'].forEach(evt => {
            document.addEventListener(evt, e => e.preventDefault());
        });
    </script>
</body>

</html>