<?php
// FILE: /tests/test_api.php

/**
 * SplashDesk - API Tests
 *
 * Test API endpoints functionality
 * Run these tests against a running instance of SplashDesk
 *
 * @package SplashDesk
 * @version 1.0.0
 */

echo "SplashDesk - API Tests\n";
echo "======================\n\n";

// Configuration
$baseUrl = 'http://localhost/api';
$apiKey = 'demo_key_techcorp_0000000000000000000000000000000000000000000000000000000000'; // From seed data (DEMO KEY)

$passed = 0;
$failed = 0;

/**
 * Make HTTP request
 */
function makeRequest($url, $method = 'GET', $data = null, $apiKey = null) {
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);

    if ($apiKey) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'X-API-KEY: ' . $apiKey,
            'Content-Type: application/json'
        ]);
    }

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'status' => $httpCode,
        'body' => json_decode($response, true)
    ];
}

// Test 1: Create Ticket via API
echo "Test 1: Create Ticket via API... ";
$response = makeRequest($baseUrl . '/tickets', 'POST', [
    'subject' => 'Test API Ticket',
    'description' => 'This is a test ticket created via API',
    'priority' => 'normal',
    'requester' => [
        'name' => 'API Test User',
        'email' => 'apitest@example.com'
    ]
], $apiKey);

if ($response['status'] === 201 && isset($response['body']['success']) && $response['body']['success']) {
    echo "PASS (Ticket: {$response['body']['ticket_number']})\n";
    $passed++;
    $testTicketId = $response['body']['ticket_id'];
} else {
    echo "FAIL (Status: {$response['status']})\n";
    $failed++;
    $testTicketId = null;
}

// Test 2: Get Ticket via API
if ($testTicketId) {
    echo "Test 2: Get Ticket via API... ";
    $response = makeRequest($baseUrl . '/tickets/' . $testTicketId, 'GET', null, $apiKey);

    if ($response['status'] === 200 && isset($response['body']['ticket'])) {
        echo "PASS\n";
        $passed++;
    } else {
        echo "FAIL (Status: {$response['status']})\n";
        $failed++;
    }
} else {
    echo "Test 2: Get Ticket via API... SKIPPED (no ticket ID)\n";
}

// Test 3: API Authentication - Invalid Key
echo "Test 3: API Authentication - Invalid Key... ";
$response = makeRequest($baseUrl . '/tickets', 'POST', [
    'subject' => 'Test',
    'description' => 'Test',
    'requester' => ['name' => 'Test', 'email' => 'test@test.com']
], 'invalid_key');

if ($response['status'] === 401) {
    echo "PASS\n";
    $passed++;
} else {
    echo "FAIL (Expected 401, got {$response['status']})\n";
    $failed++;
}

// Test 4: Email to Ticket Conversion
echo "Test 4: Email to Ticket Conversion... ";
$response = makeRequest($baseUrl . '/email-to-ticket', 'POST', [
    'from' => 'customer@example.com',
    'from_name' => 'Customer Name',
    'subject' => 'Email Test Ticket',
    'body' => 'This ticket was created from an email'
], $apiKey);

if ($response['status'] === 201 && isset($response['body']['success'])) {
    echo "PASS\n";
    $passed++;
} else {
    echo "FAIL (Status: {$response['status']})\n";
    $failed++;
}

// Test 5: API Validation - Missing Required Fields
echo "Test 5: API Validation - Missing Fields... ";
$response = makeRequest($baseUrl . '/tickets', 'POST', [
    'subject' => 'Test'
    // Missing description and requester
], $apiKey);

if ($response['status'] === 400) {
    echo "PASS\n";
    $passed++;
} else {
    echo "FAIL (Expected 400, got {$response['status']})\n";
    $failed++;
}

// Summary
echo "\n======================\n";
echo "Tests Complete\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total: " . ($passed + $failed) . "\n";
echo "======================\n\n";

echo "NOTE: API tests require SplashDesk to be running on $baseUrl\n";
echo "If tests failed, ensure the application is accessible and database is seeded.\n";

exit($failed > 0 ? 1 : 0);
