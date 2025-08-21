<?php

/**
 * Simple webhook test script for Midtrans integration
 * 
 * Usage: php test_webhook.php
 * This script simulates a Midtrans webhook notification
 */

// Configuration
$baseUrl = 'https://54390c45c650.ngrok-free.app';
$webhookUrl = $baseUrl . '/api/webhooks/midtrans';
$serverKey = 'your-midtrans-server-key'; // Replace with actual server key

// Test data
$orderId = 'ORDER-' . date('Ymd') . '-TEST123';
$statusCode = '200';
$grossAmount = '100000.00';
$transactionId = 'test-transaction-' . time();

// Generate signature
$signature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

// Webhook payload
$payload = [
    'order_id' => $orderId,
    'status_code' => $statusCode,
    'transaction_status' => 'settlement',
    'gross_amount' => $grossAmount,
    'transaction_id' => $transactionId,
    'payment_type' => 'credit_card',
    'fraud_status' => 'accept',
    'transaction_time' => date('Y-m-d H:i:s'),
    'currency' => 'IDR'
];

// Headers
$headers = [
    'Content-Type: application/json',
    'Accept: application/json',
    'X-Signature-Key: ' . $signature,
    'User-Agent: Midtrans-Test-Webhook'
];

echo "🧪 Testing Midtrans Webhook Integration\n";
echo "=====================================\n";
echo "Webhook URL: {$webhookUrl}\n";
echo "Order ID: {$orderId}\n";
echo "Signature: {$signature}\n";
echo "Payload: " . json_encode($payload, JSON_PRETTY_PRINT) . "\n";
echo "=====================================\n\n";

// Initialize cURL
$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $webhookUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false, // For testing only
]);

// Execute request
echo "📡 Sending webhook request...\n";
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

// Display results
echo "📊 Response:\n";
echo "HTTP Code: {$httpCode}\n";

if ($error) {
    echo "❌ cURL Error: {$error}\n";
} else {
    echo "✅ Response Body:\n";
    echo $response . "\n";

    // Try to decode JSON response
    $responseData = json_decode($response, true);
    if ($responseData) {
        echo "\n📋 Parsed Response:\n";
        print_r($responseData);
    }
}

echo "\n🔍 Testing Instructions:\n";
echo "1. Make sure your Laravel application is running\n";
echo "2. Ensure ngrok tunnel is active: https://54390c45c650.ngrok-free.app\n";
echo "3. Configure MIDTRANS_SERVER_KEY in your .env file\n";
echo "4. Update \$serverKey variable in this script with your actual server key\n";
echo "5. Run: php test_webhook.php\n\n";

echo "📝 Expected Results:\n";
echo "- HTTP Code: 200\n";
echo "- Response: {\"success\": true, \"message\": \"Notification processed successfully\"}\n";
echo "- Check application logs for detailed webhook processing information\n";
