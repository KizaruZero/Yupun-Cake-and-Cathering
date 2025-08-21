<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;


class Orders extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'order_id',
        'payment_method',
        'status',
        'total_price',
        'currency',
        'order_date',
        'payment_proof',
        'requested_delivery_date',
        'delivery_date',
        'custom_order',
        'midtrans_transaction_id',
        'midtrans_transaction_status',
        'midtrans_fraud_status',
        'midtrans_payment_type',
        'snap_token',
        'midtrans_request_payload',
        'midtrans_response_payload',
        'midtrans_notification_payload',
        'payment_requested_at',
        'payment_completed_at',
        'payment_failed_at',
    ];

    protected $casts = [
        'midtrans_request_payload' => 'array',
        'midtrans_response_payload' => 'array',
        'midtrans_notification_payload' => 'array',
        'payment_requested_at' => 'datetime',
        'payment_completed_at' => 'datetime',
        'payment_failed_at' => 'datetime',
        'order_date' => 'date',
        'requested_delivery_date' => 'date',
        'delivery_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        // Listen to Order status changes
        static::updated(function ($order) {
            // Cek apakah status berubah dan berubah menjadi completed
            if ($order->isDirty('status') && $order->status === 'completed') {
                // Update total_sold untuk setiap produk dalam order ini
                $order->orderItems->each(function ($orderItem) {
                    $product = $orderItem->product;
                    if ($product) {
                        // Hitung ulang total_sold
                        $totalSold = $product->orderItems()
                            ->whereHas('order', function ($query) {
                                $query->where('status', 'completed');
                            })
                            ->sum('quantity');

                        // Update total_sold
                        $product->update(['total_sold' => $totalSold]);
                    }
                });
            }

            // Jika status berubah dari completed ke status lain
            // Misalnya order dibatalkan setelah completed
            if (
                $order->isDirty('status') &&
                $order->getOriginal('status') === 'completed' &&
                $order->status !== 'completed'
            ) {

                // Update total_sold untuk setiap produk (mengurangi)
                $order->orderItems->each(function ($orderItem) {
                    $product = $orderItem->product;
                    if ($product) {
                        // Hitung ulang total_sold
                        $totalSold = $product->orderItems()
                            ->whereHas('order', function ($query) {
                                $query->where('status', 'completed');
                            })
                            ->sum('quantity');

                        // Update total_sold
                        $product->update(['total_sold' => $totalSold]);
                    }
                });
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItems::class, 'order_id');
    }

    public function scopePemasukan($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Generate unique order ID for payment gateway
     */
    public static function generateOrderId(): string
    {
        do {
            $orderId = 'ORDER-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8));
        } while (static::where('order_id', $orderId)->exists());
        
        return $orderId;
    }

    /**
     * Check if order is paid
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Check if order is pending payment
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if payment failed
     */
    public function isPaymentFailed(): bool
    {
        return in_array($this->status, ['failed', 'cancelled', 'expired']);
    }

    /**
     * Mark order as paid
     */
    public function markAsPaid(): void
    {
        $this->update([
            'status' => 'paid',
            'payment_completed_at' => now(),
        ]);
    }

    /**
     * Mark order as failed
     */
    public function markAsFailed(string $reason = null): void
    {
        $this->update([
            'status' => 'failed',
            'payment_failed_at' => now(),
        ]);
    }

    /**
     * Update Midtrans transaction data
     */
    public function updateMidtransData(array $data): void
    {
        $this->update([
            'midtrans_transaction_id' => $data['transaction_id'] ?? $this->midtrans_transaction_id,
            'midtrans_transaction_status' => $data['transaction_status'] ?? $this->midtrans_transaction_status,
            'midtrans_fraud_status' => $data['fraud_status'] ?? $this->midtrans_fraud_status,
            'midtrans_payment_type' => $data['payment_type'] ?? $this->midtrans_payment_type,
            'midtrans_notification_payload' => $data['notification_payload'] ?? $this->midtrans_notification_payload,
        ]);
    }

    /**
     * Map Midtrans status to order status
     */
    public static function mapMidtransStatus(string $transactionStatus, string $fraudStatus = null): string
    {
        $statusMapping = config('midtrans.status_mapping', []);
        
        // Handle fraud status for capture
        if ($transactionStatus === 'capture') {
            if ($fraudStatus === 'challenge') {
                return 'pending';
            } elseif ($fraudStatus === 'accept') {
                return 'paid';
            } elseif ($fraudStatus === 'deny') {
                return 'failed';
            }
        }
        
        return $statusMapping[$transactionStatus] ?? 'pending';
    }

}
