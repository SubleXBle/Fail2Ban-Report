<?php
// includes/actions/reports/abuseipdb.php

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
$apiKey = trim($config['AbuseIPDB API Key']['abuseipdb_key'] ?? '');

// Get and strictly validate IP from POST
$ipToCheck = trim($_POST['ip'] ?? '');

if (!$apiKey) {
    echo json_encode([
        'success' => false,
        'message' => 'AbuseIPDB API key not set.',
        'type' => 'error'
    ]);
    return;
}

if (!filter_var($ipToCheck, FILTER_VALIDATE_IP)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or missing IP address for AbuseIPDB check.',
        'type' => 'error'
    ]);
    return;
}

// API Call
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.abuseipdb.com/api/v2/check?ipAddress=" . urlencode($ipToCheck),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Key: $apiKey",
        "Accept: application/json"
    ],
]);

$response = curl_exec($curl);
$curlError = curl_error($curl);
curl_close($curl);

if (!$response) {
    echo json_encode([
        'success' => false,
        'message' => $curlError ?: 'AbuseIPDB request failed.',
        'type' => 'error'
    ]);
    return;
}

$json = json_decode($response, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'success' => false,
        'message' => 'AbuseIPDB: Invalid JSON response.',
        'type' => 'error',
        'raw_response' => $response
    ]);
    return;
}

$count = $json['data']['totalReports'] ?? null;
if ($count === null) {
    echo json_encode([
        'success' => false,
        'message' => 'AbuseIPDB: Unexpected API response structure.',
        'type' => 'error',
        'raw_response' => $response
    ]);
    return;
}

$msg = "AbuseIPDB: $ipToCheck was reported $count time(s).";

echo json_encode([
    'success' => true,
    'message' => $msg,
    'type' => ($count >= 10) ? 'error' : (($count > 0) ? 'info' : 'success'),
    'data' => $json
]);
