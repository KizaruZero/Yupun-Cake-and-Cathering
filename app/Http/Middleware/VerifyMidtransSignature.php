<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyMidtransSignature
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip verification in local environment for testing
        if (config('app.env') === 'local' && config('app.debug')) {
            Log::info('Skipping Midtrans signature verification in local environment');
            return $next($request);
        }

        try {
            // Get signature from header
            $receivedSignature = $request->header('x-signature-key');
            
            if (!$receivedSignature) {
                Log::warning('Midtrans webhook missing signature header');
                return response()->json([
                    'success' => false,
                    'message' => 'Missing signature header'
                ], 400);
            }

            // Get required fields from request
            $orderId = $request->input('order_id');
            $statusCode = $request->input('status_code');
            $grossAmount = $request->input('gross_amount');

            if (!$orderId || !$statusCode || !$grossAmount) {
                Log::warning('Midtrans webhook missing required fields', [
                    'order_id' => $orderId,
                    'status_code' => $statusCode,
                    'gross_amount' => $grossAmount,
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required fields'
                ], 400);
            }

            // Calculate expected signature
            $serverKey = config('midtrans.server_key');
            $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

            // Verify signature
            if (!hash_equals($expectedSignature, $receivedSignature)) {
                Log::error('Midtrans webhook signature verification failed', [
                    'order_id' => $orderId,
                    'expected_signature' => $expectedSignature,
                    'received_signature' => $receivedSignature,
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid signature'
                ], 403);
            }

            Log::info('Midtrans webhook signature verified successfully', [
                'order_id' => $orderId,
            ]);

            return $next($request);

        } catch (\Exception $e) {
            Log::error('Error verifying Midtrans signature', [
                'error' => $e->getMessage(),
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Signature verification failed'
            ], 500);
        }
    }
}