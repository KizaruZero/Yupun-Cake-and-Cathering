<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use App\Models\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Create a new payment transaction
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createPayment(Request $request)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required',
                ], 401);
            }

            // Validate request
            $validator = Validator::make($request->all(), [
                'requested_delivery_date' => 'required|date|after_or_equal:today',
                'custom_order' => 'nullable|string|max:1000',
                'cart_items' => 'required|array|min:1',
                'cart_items.*.product_id' => 'required|exists:products,id',
                'cart_items.*.quantity' => 'required|integer|min:1',
                'cart_items.*.price' => 'required|numeric|min:0',
                'cart_items.*.name' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $orderData = $request->only([
                'requested_delivery_date',
                'custom_order',
                'cart_items'
            ]);

            // Create Snap token
            $result = $this->paymentService->createSnapToken($orderData, $user);

            if ($result['success']) {
                // Clear cart from session if exists
                session()->forget('cart');

                return response()->json([
                    'success' => true,
                    'message' => 'Payment token created successfully',
                    'data' => [
                        'snap_token' => $result['snap_token'],
                        'order_id' => $result['order_id'],
                        'total_price' => $result['total_price'],
                        'currency' => $result['currency'],
                        'client_key' => config('midtrans.client_key'),
                        'snap_url' => config('midtrans.snap_url'),
                    ],
                ], 201);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Payment creation failed', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
            ], 500);
        }
    }

    /**
     * Handle Midtrans webhook notification
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function handleWebhook(Request $request)
    {
        try {
            Log::info('Midtrans webhook received', [
                'headers' => $request->headers->all(),
                'body' => $request->all(),
            ]);

            $result = $this->paymentService->handleNotification();

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('Webhook processing failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Webhook processing failed',
            ], 500);
        }
    }

    /**
     * Get payment status
     * 
     * @param string $orderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentStatus(string $orderId)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required',
                ], 401);
            }

            // Find order and verify ownership
            $order = Orders::where('order_id', $orderId)
                          ->where('user_id', $user->id)
                          ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                ], 404);
            }

            // Get latest status from Midtrans
            $result = $this->paymentService->getPaymentStatus($orderId);

            if ($result['success']) {
                // Refresh order data
                $order->refresh();

                return response()->json([
                    'success' => true,
                    'data' => [
                        'order_id' => $orderId,
                        'status' => $order->status,
                        'transaction_status' => $result['transaction_status'],
                        'fraud_status' => $result['fraud_status'],
                        'payment_type' => $result['payment_type'],
                        'gross_amount' => $result['gross_amount'],
                        'payment_requested_at' => $order->payment_requested_at,
                        'payment_completed_at' => $order->payment_completed_at,
                        'payment_failed_at' => $order->payment_failed_at,
                        'created_at' => $order->created_at,
                        'updated_at' => $order->updated_at,
                    ],
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Get payment status failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
            ], 500);
        }
    }

    /**
     * Cancel payment
     * 
     * @param string $orderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function cancelPayment(string $orderId)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required',
                ], 401);
            }

            // Find order and verify ownership
            $order = Orders::where('order_id', $orderId)
                          ->where('user_id', $user->id)
                          ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                ], 404);
            }

            // Check if order can be cancelled
            if ($order->isPaid()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot cancel paid order',
                ], 400);
            }

            if ($order->isPaymentFailed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order is already cancelled or failed',
                ], 400);
            }

            // Cancel payment
            $result = $this->paymentService->cancelPayment($orderId);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Cancel payment failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
            ], 500);
        }
    }

    /**
     * Get Midtrans configuration for frontend
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getConfig()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'client_key' => config('midtrans.client_key'),
                'snap_url' => config('midtrans.snap_url'),
                'is_production' => config('midtrans.is_production'),
            ],
        ]);
    }

    /**
     * Payment finish callback (for redirect flow)
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function paymentFinish(Request $request)
    {
        $orderId = $request->get('order_id');
        $statusCode = $request->get('status_code');
        $transactionStatus = $request->get('transaction_status');

        Log::info('Payment finish callback', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'transaction_status' => $transactionStatus,
        ]);

        // Redirect to frontend with payment result
        return redirect()->to(config('app.url') . "/payment-result?order_id={$orderId}&status={$transactionStatus}");
    }

    /**
     * Payment unfinish callback (for redirect flow)
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function paymentUnfinish(Request $request)
    {
        $orderId = $request->get('order_id');

        Log::info('Payment unfinish callback', ['order_id' => $orderId]);

        // Redirect to frontend
        return redirect()->to(config('app.url') . "/payment-result?order_id={$orderId}&status=unfinish");
    }

    /**
     * Payment error callback (for redirect flow)
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function paymentError(Request $request)
    {
        $orderId = $request->get('order_id');

        Log::info('Payment error callback', ['order_id' => $orderId]);

        // Redirect to frontend
        return redirect()->to(config('app.url') . "/payment-result?order_id={$orderId}&status=error");
    }
}