<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Midtrans Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Midtrans payment gateway integration.
    | This configuration supports both Sandbox and Production environments.
    |
    */

    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    
    /*
    |--------------------------------------------------------------------------
    | Midtrans URLs
    |--------------------------------------------------------------------------
    |
    | These URLs are automatically set based on the environment.
    | You typically don't need to change these values.
    |
    */
    'api_url' => env('MIDTRANS_IS_PRODUCTION', false) 
        ? 'https://api.midtrans.com/v2'
        : 'https://api.sandbox.midtrans.com/v2',
    
    'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',

    /*
    |--------------------------------------------------------------------------
    | Payment Settings
    |--------------------------------------------------------------------------
    |
    | Default settings for payment transactions.
    |
    */
    'currency' => 'IDR',
    'timeout' => 24, // hours
    
    /*
    |--------------------------------------------------------------------------
    | Webhook Settings
    |--------------------------------------------------------------------------
    |
    | Settings for handling Midtrans webhook notifications.
    |
    */
    'webhook_url' => env('APP_URL') . '/api/webhooks/midtrans',
    
    /*
    |--------------------------------------------------------------------------
    | Status Mapping
    |--------------------------------------------------------------------------
    |
    | Mapping of Midtrans transaction status to application order status.
    |
    */
    'status_mapping' => [
        'capture' => 'paid',
        'settlement' => 'paid',
        'pending' => 'pending',
        'deny' => 'failed',
        'failure' => 'failed',
        'cancel' => 'cancelled',
        'expire' => 'expired',
        'refund' => 'refunded',
        'partial_refund' => 'refunded',
        'chargeback' => 'refunded',
        'partial_chargeback' => 'refunded',
    ],
];