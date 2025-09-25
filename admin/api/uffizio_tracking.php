<?php
// Fix the include path relative to this file (__DIR__ is /admin/api)
require_once __DIR__ . '/../../includes/config.php';  // Adjust path to includes/config.php

// Replace with your actual API key securely stored in config.php or environment variables
$apiKey = defined('API_UFFIZIO_KEY') ? API_UFFIZIO_KEY : 'your-uffizio-api-key-here';

function callUffizioApi($endpoint, $params = [])
{
    global $apiKey;
    $url = "https://api.uffizio.com/$endpoint";

    // Construct query string for GET request if params exist
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $apiKey",
            "Accept: application/json",
        ],
        CURLOPT_TIMEOUT => 10,
    ]);

    $response = curl_exec($curl);
    if (curl_errno($curl)) {
        curl_close($curl);
        return ['success' => false, 'error' => curl_error($curl)];
    }
    curl_close($curl);

    $data = json_decode($response, true);

    if ($data === null) {
        return ['success' => false, 'error' => 'Invalid JSON response'];
    }

    return ['success' => true, 'data' => $data];
}

// Get vehicle_id from GET parameters
$vehicleId = $_GET['vehicle_id'] ?? null;

header('Content-Type: application/json');

if (!$vehicleId) {
    echo json_encode(['success' => false, 'error' => 'vehicle_id parameter is required']);
    exit();
}

// Call Uffizio API tracking endpoint with vehicle_id
$result = callUffizioApi('tracking', ['vehicle_id' => $vehicleId]);

echo json_encode($result);
