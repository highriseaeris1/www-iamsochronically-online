<?php
// main entry point
$titles = [
    "site is UP!",
    "we good",
    "hi :3",
    "hungry yet?",
    "welcome"
];
$random_title = $titles[array_rand($titles)];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $random_title; ?></title>
    <meta name="description" content="random site (not worth your time)">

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
        function updateTime(timezone) {
            const now = new Date();
            let options = {
                hour: '2-digit', minute: '2-digit', second: '2-digit',
                hour12: false
            };
            if (timezone) {
                try {
                    options.timeZone = timezone;
                } catch (e) {
                    console.warn("invalid timezone, falling back to local time.");
                }
            }

            document.getElementById('current-time').innerText = now.toLocaleTimeString('en-US', options).toLowerCase();
        }

        let timeInterval = setInterval(() => updateTime(), 1000);
        let userTimezone = null;

        // --- feature 2: fetch ip and location data ---
        // tries server proxy first, then direct api as fallback
        function applyIpData(data) {
            document.getElementById('user-ip').innerText = data.ip || '-';
            document.getElementById('user-location').innerText = (data.city || data.country || '-').toLowerCase();

            const flagImg = document.getElementById('user-flag');
            if (data.country_code) {
                flagImg.src = `https://flagcdn.com/w20/${data.country_code.toLowerCase()}.png`;
                flagImg.style.display = 'inline-block';
            }

            if (data.timezone) {
                userTimezone = data.timezone;
                clearInterval(timeInterval);
                timeInterval = setInterval(() => updateTime(userTimezone), 1000);
                updateTime(userTimezone);
            }
        }

        function fetchIpInfo() {
            // attempt 1: our own server-side proxy
            fetch('ipinfo.php?t=' + Date.now(), { cache: 'no-store' })
                .then(r => r.ok ? r.json() : Promise.reject('proxy failed'))
                .then(data => {
                    if (data.success && data.ip) {
                        applyIpData(data);
                    } else {
                        throw new Error('empty proxy response');
                    }
                })
                .catch(() => {
                    // attempt 2: direct api call as fallback
                    fetch('https://get.geojs.io/v1/ip/geo.json')
                        .then(r => r.ok ? r.json() : Promise.reject('geojs failed'))
                        .then(data => applyIpData(data))
                        .catch(err => {
                            console.error("all ip fetch attempts failed: ", err);
                            document.getElementById('user-ip').innerText = '-';
                            document.getElementById('user-location').innerText = '-';
                        });
                });
        }

        fetchIpInfo();

        // --- feature 3: live ping measurement ---
        // pings the server exactly where it's hosted
        const hostUrl = window.location.protocol + "//" + window.location.host;

        function measurePing() {
            const start = performance.now();
            fetch(hostUrl + '/ping.php?t=' + Date.now(), { cache: 'no-store' })
                .then(response => {
                    if (!response.ok) throw new Error("status " + response.status);
                    return response.json();
                })
                .then(() => {
                    const end = performance.now();
                    const pingTime = Math.round(end - start);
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

        // run initial ping, then set interval for every 1s
        measurePing();
        setInterval(measurePing, 1000);
    </script>
</body>

</html>