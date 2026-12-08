<?php
// includes/actions/reports/ipinfo.php

// Corrected path to resolve to includes/paths.php properly (Fix against Fatal Error)
require_once __DIR__ . '/../../paths.php';

// Security Gate: Enforce administrator privileges on direct and included calls
if (!function_exists('is_admin') || !is_admin()) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Forbidden: Administrator privileges required.',
        'type' => 'error'
    ]);
    exit;
}

// Load configuration
$config = parse_ini_file($PATHS['config'] . "fail2ban-report.config", true);
$apiKey = trim($config['IP-Info API Key']['ipinfo_key'] ?? '');

// Get and strictly validate IP from POST
$ipToCheck = trim($_POST['ip'] ?? '');

if (!$apiKey) {
    echo json_encode([
        'success' => false,
        'message' => 'IPInfo API key not set.',
        'type' => 'error'
    ]);
    return;
}

if (!filter_var($ipToCheck, FILTER_VALIDATE_IP)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or missing IP address for IPInfo check.',
        'type' => 'error'
    ]);
    return;
}

// API Call
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://ipinfo.io/" . urlencode($ipToCheck) . "/json?token=" . urlencode($apiKey),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["Accept: application/json"],
]);

$response = curl_exec($curl);
$curlError = curl_error($curl);
curl_close($curl);

if (!$response) {
    echo json_encode([
        'success' => false,
        'message' => $curlError ?: 'IPInfo request failed.',
        'type' => 'error'
    ]);
    return;
}

$json = json_decode($response, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'success' => false,
        'message' => 'IPInfo: Invalid JSON response.',
        'type' => 'error',
        'raw_response' => $response
    ]);
    return;
}

$msg = "IPInfo: {$json['ip'] ?? 'unknown'} - Hostname: {$json['hostname'] ?? 'N/A'}, Location: {$json['city'] ?? 'N/A'}, {$json['region'] ?? 'N/A'}, {$json['country'] ?? 'N/A'}, Org: {$json['org'] ?? 'N/A'}";

echo json_encode([
    'success' => true,
    'message' => $msg,
    'type' => 'info',
    'data' => $json
]);
