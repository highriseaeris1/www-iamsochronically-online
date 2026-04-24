<?php
// main entry point

// --- security headers (anti-scraping, same purpose as robots.txt) ---
header("X-Frame-Options: DENY");
header("Referrer-Policy: no-referrer");
header("Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=(), browsing-topics=()");
header("X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate");

$titles = [
    "site is UP!",
    "we good",
    "hi :3",
    "hungry yet?",
    "welcome"
];
$random_title = $titles[array_rand($titles)];

// --- read ip from request headers (no outbound api calls) ---
$ip = $_SERVER['HTTP_CF_CONNECTING_IP']
    ?? $_SERVER['HTTP_X_FORWARDED_FOR']
    ?? $_SERVER['HTTP_X_REAL_IP']
    ?? $_SERVER['REMOTE_ADDR']
    ?? '';
if (strpos($ip, ',') !== false) {
    $ip = trim(explode(',', $ip)[0]);
}
$country_code = strtolower($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $random_title; ?></title>
    <meta name="description" content="random site (not worth your time)">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate">

    <!-- inline css (avoids anubis intercepting separate css requests) -->
    <style>
    <?php include 'assets/css/style.css'; ?>
    </style>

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

        <!-- featured image (inlined to bypass anubis) -->
        <img src="data:image/gif;base64,<?php echo base64_encode(file_get_contents('assets/images/party.gif')); ?>" alt="catPARTY" class="hero-image">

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
                <span class="info-value" id="user-ip"><?php echo htmlspecialchars($ip ?: 'scanning...'); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">location</span>
                <span class="info-value">
                    <span id="user-location">detecting...</span>
                    <?php if ($country_code && $country_code !== 'xx'): ?>
                    <img src="https://flagcdn.com/w20/<?php echo $country_code; ?>.png" alt="flag" class="flag">
                    <?php else: ?>
                    <img src="" alt="flag" id="user-flag" class="flag" style="display: none;">
                    <?php endif; ?>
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
                    <img src="data:image/svg+xml;base64,<?php echo base64_encode(file_get_contents('assets/images/logo-nevacloud.svg')); ?>" alt="nevacloud">
                </a>
                <a href="https://www.hostinger.com/id/domain-murah" target="_blank" rel="noopener noreferrer">
                    <img src="data:image/svg+xml;base64,<?php echo base64_encode(file_get_contents('assets/images/logo-hostinger.svg')); ?>" alt="hostinger">
                </a>
                <a href="https://dash.cloudflare.com/" target="_blank" rel="noopener noreferrer">
                    <img src="data:image/svg+xml;base64,<?php echo base64_encode(file_get_contents('assets/images/logo-cloudflare.svg')); ?>" alt="cloudflare">
                </a>
            </div>
        </div>
    </div>

    <!-- client-side script for dynamic values -->
    <script>
        // --- feature 1: update time ---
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

        // --- feature 2: fetch location from browser (geo api) ---
        // the browser fetches this directly — no server-side call needed
        fetch('https://get.geojs.io/v1/ip/geo.json')
            .then(r => r.json())
            .then(data => {
                if (data.city) {
                    document.getElementById('user-location').innerText = data.city.toLowerCase();
                }
                // set flag if not already rendered server-side
                const flagEl = document.getElementById('user-flag');
                if (flagEl && data.country_code) {
                    flagEl.src = `https://flagcdn.com/w20/${data.country_code.toLowerCase()}.png`;
                    flagEl.style.display = 'inline-block';
                }
                // update ip if server didn't have it
                const ipEl = document.getElementById('user-ip');
                if (ipEl.innerText === 'scanning...' && data.ip) {
                    ipEl.innerText = data.ip;
                }
            })
            .catch(() => {
                const loc = document.getElementById('user-location');
                if (loc.innerText === 'detecting...') loc.innerText = '-';
            });

        // --- feature 3: live ping measurement ---
        // uses resource timing api for accurate server latency (no dns/tls overhead)
        let pingCounter = 0;

        function measurePing() {
            const pingUrl = 'ping.php?p=' + (pingCounter++);
            fetch(pingUrl, { cache: 'no-store' })
                .then(response => {
                    if (!response.ok) throw new Error("status " + response.status);

                    // get accurate timing from resource timing api
                    const entries = performance.getEntriesByName(window.location.origin + '/' + pingUrl, 'resource');
                    const entry = entries.length ? entries[entries.length - 1] : null;

                    let pingTime;
                    if (entry && entry.responseStart > 0 && entry.requestStart > 0) {
                        // server processing + network transit only
                        pingTime = Math.round(entry.responseStart - entry.requestStart);
                    } else if (entry && entry.responseEnd > 0 && entry.fetchStart > 0) {
                        // fallback: full round trip
                        pingTime = Math.round(entry.responseEnd - entry.fetchStart);
                    } else {
                        return; // skip this measurement
                    }

                    const badge = document.getElementById('ping-badge');
                    const statusText = document.getElementById('ping-status-text');
                    document.getElementById('server-ping').innerText = pingTime;

                    if (pingTime < 150) {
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