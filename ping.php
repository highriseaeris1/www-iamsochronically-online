<?php
// ultra-minimal ping endpoint — 204 no content, zero body
// reduces http overhead to absolute minimum for realistic latency measurement
http_response_code(204);
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Timing-Allow-Origin: *');
