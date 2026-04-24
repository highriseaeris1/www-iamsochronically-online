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

        // --- feature 2: live ip and location detection ---
        // refreshes every 15s and retries on failure
        let geoRetries = 0;

        function updateNetworkInfo() {
            fetch('https://get.geojs.io/v1/ip/geo.json')
                .then(r => {
                    if (!r.ok) throw new Error('geo api error');
                    return r.json();
                })
                .then(data => {
                    geoRetries = 0;
                    if (data.ip) document.getElementById('user-ip').innerText = data.ip;
                    if (data.city) document.getElementById('user-location').innerText = data.city.toLowerCase();
                    const flagEl = document.getElementById('user-flag');
                    if (flagEl && data.country_code) {
                        flagEl.src = `https://flagcdn.com/w20/${data.country_code.toLowerCase()}.png`;
                        flagEl.style.display = 'inline-block';
                    }
                })
                .catch(() => {
                    // retry up to 5 times with 3s delay on failure
                    if (geoRetries < 5) {
                        geoRetries++;
                        setTimeout(updateNetworkInfo, 3000);
                    }
                });
        }

        updateNetworkInfo();
        setInterval(updateNetworkInfo, 15000);

        // --- feature 3: live ping measurement ---
        // measures time-to-first-byte via xhr to minimal 204 endpoint
        function measurePing() {
            const xhr = new XMLHttpRequest();
            const start = performance.now();
            let headerTime = 0;

            xhr.timeout = 5000;

            xhr.onreadystatechange = function() {
                if (xhr.readyState === 2) {
                    headerTime = performance.now();
                }
                if (xhr.readyState === 4) {
                    if ((xhr.status === 200 || xhr.status === 204) && headerTime > 0) {
                        const pingTime = Math.round(headerTime - start);
                        const badge = document.getElementById('ping-badge');
                        const statusText = document.getElementById('ping-status-text');
                        document.getElementById('server-ping').innerText = pingTime;

                        if (pingTime < 200) {
                            badge.className = 'status-badge';
                            statusText.innerText = '200 ok: ';
                        } else {
                            badge.className = 'status-badge status-warning';
                            statusText.innerText = '200 ok (slow): ';
                        }
                    } else if (xhr.status > 0 && xhr.status !== 200 && xhr.status !== 204) {
                        document.getElementById('ping-badge').className = 'status-badge status-error';
                        document.getElementById('ping-status-text').innerText = 'error: ';
                        document.getElementById('server-ping').innerText = 'offline';
                    }
                }
            };

            xhr.ontimeout = function() {
                document.getElementById('ping-badge').className = 'status-badge status-error';
                document.getElementById('ping-status-text').innerText = 'error: ';
                document.getElementById('server-ping').innerText = 'timeout';
            };

            xhr.onerror = function() {
                document.getElementById('ping-badge').className = 'status-badge status-error';
                document.getElementById('ping-status-text').innerText = 'error: ';
                document.getElementById('server-ping').innerText = 'offline';
            };

            xhr.open('GET', 'ping.php?t=' + Date.now(), true);
            xhr.send();
        }

        measurePing();
        setInterval(measurePing, 2000);

        // --- feature 4: instant reconnection detection ---
        window.addEventListener('online', () => {
            // immediately refresh everything when connection returns
            geoRetries = 0;
            updateNetworkInfo();
            measurePing();
        });

        window.addEventListener('offline', () => {
            document.getElementById('ping-badge').className = 'status-badge status-error';
            document.getElementById('ping-status-text').innerText = 'error: ';
            document.getElementById('server-ping').innerText = 'offline';
        });

        // --- feature 5: disable copy, paste, and right-click ---
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.addEventListener('copy', e => e.preventDefault());
        document.addEventListener('cut', e => e.preventDefault());
        document.addEventListener('paste', e => e.preventDefault());
        document.addEventListener('selectstart', e => e.preventDefault());
    </script>
</body>

</html>