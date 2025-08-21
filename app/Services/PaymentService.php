<?php

namespace App\Services;

use App\Models\Orders;
use App\Models\OrderItems;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use Midtrans\Notification;

class PaymentService
{
    public function __construct()
    {
        $this->configureMidtrans();
    }

    /**
     * Configure Midtrans settings
     */
    private function configureMidtrans(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    /**
     * Create Snap payment token
     */
    public function createSnapToken(array $orderData, User $user): array
    {
        try {
            DB::beginTransaction();

            // Generate unique order ID
            $orderId = Orders::generateOrderId();

            // Calculate total price
            $totalPrice = collect($orderData['cart_items'])->sum(function ($item) {
                return $item['price'] * $item['quantity'];
            });

            // Create order record first
            $order = Orders::create([
                'user_id' => $user->id,
                'order_id' => $orderId,
                'payment_method' => 'midtrans_snap',
                'status' => 'created',
                'total_price' => $totalPrice,
                'currency' => config('midtrans.currency', 'IDR'),
                'order_date' => now(),
                'requested_delivery_date' => $orderData['requested_delivery_date'],
                'custom_order' => $orderData['custom_order'] ?? null,
                'payment_requested_at' => now(),
            ]);

            // Create order items
            foreach ($orderData['cart_items'] as $item) {
                OrderItems::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['price'] * $item['quantity'],
                ]);
            }

            // Prepare Snap transaction parameters
            $params = $this->buildSnapParams($order, $user, $orderData['cart_items']);

            // Store request payload for audit
            $order->update([
                'midtrans_request_payload' => $params,
            ]);

            // Get Snap token from Midtrans
            $snapToken = Snap::getSnapToken($params);

            // Update order with snap token
            $order->update([
                'snap_token' => $snapToken,
                'status' => 'pending',
            ]);

            DB::commit();

            Log::info('Snap token created successfully', [
                'order_id' => $orderId,
                'user_id' => $user->id,
                'total_price' => $totalPrice,
            ]);

            return [
                'success' => true,
                'snap_token' => $snapToken,
                'order_id' => $orderId,
                'total_price' => $totalPrice,
                'currency' => config('midtrans.currency', 'IDR'),
            ];

        } catch (\Exception $e) {
            DB::rollback();
            
            Log::error('Failed to create Snap token', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
                'order_data' => $orderData,
            ]);

            return [
                'success' => false,
                'message' => 'Failed to create payment token: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Build Snap transaction parameters
     */
    private function buildSnapParams(Orders $order, User $user, array $cartItems): array
    {
        $itemDetails = [];
        foreach ($cartItems as $item) {
            $itemDetails[] = [
                'id' => $item['product_id'],
                'price' => (int) $item['price'],
                'quantity' => (int) $item['quantity'],
                'name' => $item['name'] ?? 'Product ' . $item['product_id'],
            ];
        }

        // Add custom order as item if exists
        if ($order->custom_order) {
            $itemDetails[] = [
                'id' => 'custom-order',
                'price' => 0,
                'quantity' => 1,
                'name' => 'Custom Order: ' . substr($order->custom_order, 0, 50),
            ];
        }

        return [
            'transaction_details' => [
                'order_id' => $order->order_id,
                'gross_amount' => (int) $order->total_price,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
            ],
            'enabled_payments' => [
                'credit_card',
                'cimb_clicks',
                'bca_klikbca',
                'bca_klikpay',
                'bri_epay',
                'echannel',
                'permata_va',
                'bca_va',
                'bni_va',
                'bri_va',
                'other_va',
                'gopay',
                'indomaret',
                'alfamart',
                'danamon_online',
                'akulaku',
            ],
            'callbacks' => [
                'finish' => config('app.url') . '/payment/finish',
                'unfinish' => config('app.url') . '/payment/unfinish',
                'error' => config('app.url') . '/payment/error',
            ],
            'expiry' => [
                'start_time' => date('Y-m-d H:i:s O'),
                'unit' => 'hours',
                'duration' => config('midtrans.timeout', 24),
            ],
        ];
    }

    /**
     * Handle webhook notification from Midtrans
     */
    public function handleNotification(): array
    {
        try {
            $notification = new Notification();

            $orderId = $notification->order_id;
            $transactionStatus = $notification->transaction_status;
            $fraudStatus = $notification->fraud_status ?? null;
            $transactionId = $notification->transaction_id;
            $paymentType = $notification->payment_type;
            $grossAmount = $notification->gross_amount;

            Log::info('Midtrans notification received', [
                'order_id' => $orderId,
                'transaction_status' => $transactionStatus,
                'fraud_status' => $fraudStatus,
                'transaction_id' => $transactionId,
                'payment_type' => $paymentType,
            ]);

            // Find order
            $order = Orders::where('order_id', $orderId)->first();
            if (!$order) {
                Log::error('Order not found for notification', ['order_id' => $orderId]);
                return ['success' => false, 'message' => 'Order not found'];
            }

            // Verify signature
            if (!$this->verifySignature($orderId, $transactionStatus, $grossAmount)) {
                Log::error('Invalid signature for notification', ['order_id' => $orderId]);
                return ['success' => false, 'message' => 'Invalid signature'];
            }

            // Update order with notification data
            $order->updateMidtransData([
                'transaction_id' => $transactionId,
                'transaction_status' => $transactionStatus,
                'fraud_status' => $fraudStatus,
                'payment_type' => $paymentType,
                'notification_payload' => $notification->getResponse(),
            ]);

            // Map status and update order
            $newStatus = Orders::mapMidtransStatus($transactionStatus, $fraudStatus);
            
            // Only update status if it's different to avoid unnecessary updates
            if ($order->status !== $newStatus) {
                $order->update(['status' => $newStatus]);

                // Set payment timestamps based on status
                if ($newStatus === 'paid') {
                    $order->update(['payment_completed_at' => now()]);
                } elseif (in_array($newStatus, ['failed', 'cancelled', 'expired'])) {
                    $order->update(['payment_failed_at' => now()]);
                }

                Log::info('Order status updated', [
                    'order_id' => $orderId,
                    'old_status' => $order->status,
                    'new_status' => $newStatus,
                ]);
            }

            return [
                'success' => true,
                'message' => 'Notification processed successfully',
                'order_id' => $orderId,
                'status' => $newStatus,
            ];

        } catch (\Exception $e) {
            Log::error('Failed to process Midtrans notification', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to process notification: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Verify Midtrans signature
     */
    private function verifySignature(string $orderId, string $statusCode, string $grossAmount): bool
    {
        $serverKey = config('midtrans.server_key');
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        $receivedSignature = $_SERVER['HTTP_X_SIGNATURE_KEY'] ?? '';

        return hash_equals($expectedSignature, $receivedSignature);
    }

    /**
     * Get payment status from Midtrans
     */
    public function getPaymentStatus(string $orderId): array
    {
        try {
            $order = Orders::where('order_id', $orderId)->first();
            if (!$order) {
                return ['success' => false, 'message' => 'Order not found'];
            }

            // Query Midtrans for current status
            $status = Transaction::status($orderId);

            // Update local order with latest status
            $order->updateMidtransData([
                'transaction_status' => $status->transaction_status,
                'fraud_status' => $status->fraud_status ?? null,
                'payment_type' => $status->payment_type ?? null,
                'midtrans_response_payload' => (array) $status,
            ]);

            $mappedStatus = Orders::mapMidtransStatus(
                $status->transaction_status,
                $status->fraud_status ?? null
            );

            // Update order status if different
            if ($order->status !== $mappedStatus) {
                $order->update(['status' => $mappedStatus]);
            }

            return [
                'success' => true,
                'order_id' => $orderId,
                'status' => $mappedStatus,
                'transaction_status' => $status->transaction_status,
                'fraud_status' => $status->fraud_status ?? null,
                'payment_type' => $status->payment_type ?? null,
                'gross_amount' => $status->gross_amount ?? null,
            ];

        } catch (\Exception $e) {
            Log::error('Failed to get payment status', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to get payment status: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Cancel payment
     */
    public function cancelPayment(string $orderId): array
    {
        try {
            $order = Orders::where('order_id', $orderId)->first();
            if (!$order) {
                return ['success' => false, 'message' => 'Order not found'];
            }

            // Cancel transaction in Midtrans
            Transaction::cancel($orderId);

            // Update local order status
            $order->update([
                'status' => 'cancelled',
                'payment_failed_at' => now(),
            ]);

            Log::info('Payment cancelled', ['order_id' => $orderId]);

            return [
                'success' => true,
                'message' => 'Payment cancelled successfully',
                'order_id' => $orderId,
            ];

        } catch (\Exception $e) {
            Log::error('Failed to cancel payment', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to cancel payment: ' . $e->getMessage(),
            ];
        }
    }
}