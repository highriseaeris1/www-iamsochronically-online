<?php
// simple api endpoint to respond to ping requests and measure latency
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// returning current microtime to acknowledge request
echo json_encode(['status' => 'pong', 'server_time' => microtime(true)]);
?>
