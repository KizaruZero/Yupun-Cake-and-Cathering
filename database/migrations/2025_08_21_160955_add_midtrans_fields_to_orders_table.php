<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Add unique order_id for payment gateway
            $table->string('order_id')->unique()->nullable()->after('id');
            
            // Midtrans transaction details
            $table->string('midtrans_transaction_id')->nullable()->after('payment_method');
            $table->string('midtrans_transaction_status')->nullable()->after('midtrans_transaction_id');
            $table->string('midtrans_fraud_status')->nullable()->after('midtrans_transaction_status');
            $table->string('midtrans_payment_type')->nullable()->after('midtrans_fraud_status');
            $table->string('snap_token')->nullable()->after('midtrans_payment_type');
            
            // Store raw gateway payloads for auditing
            $table->json('midtrans_request_payload')->nullable()->after('snap_token');
            $table->json('midtrans_response_payload')->nullable()->after('midtrans_request_payload');
            $table->json('midtrans_notification_payload')->nullable()->after('midtrans_response_payload');
            
            // Currency support
            $table->string('currency', 3)->default('IDR')->after('total_price');
            
            // Payment gateway timestamps
            $table->timestamp('payment_requested_at')->nullable()->after('delivery_date');
            $table->timestamp('payment_completed_at')->nullable()->after('payment_requested_at');
            $table->timestamp('payment_failed_at')->nullable()->after('payment_completed_at');
            
            // Update status enum to include new payment statuses
            $table->dropColumn('status');
        });
        
        // Re-add status column with updated enum values
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', [
                'created',      // Order created, payment not initiated
                'pending',      // Payment initiated but not completed
                'paid',         // Payment completed successfully
                'failed',       // Payment failed
                'cancelled',    // Order cancelled
                'expired',      // Payment expired
                'refunded',     // Payment refunded
                'processing',   // Order being processed (existing)
                'ready',        // Order ready for pickup (existing)
                'completed'     // Order completed (existing)
            ])->default('created')->after('payment_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Drop the new status column first
            $table->dropColumn('status');
        });
        
        // Re-add original status column
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['new', 'processing', 'ready', 'completed', 'cancelled'])->default('new')->after('payment_method');
        });
        
        Schema::table('orders', function (Blueprint $table) {
            // Drop Midtrans-related columns
            $table->dropColumn([
                'order_id',
                'midtrans_transaction_id',
                'midtrans_transaction_status',
                'midtrans_fraud_status',
                'midtrans_payment_type',
                'snap_token',
                'midtrans_request_payload',
                'midtrans_response_payload',
                'midtrans_notification_payload',
                'currency',
                'payment_requested_at',
                'payment_completed_at',
                'payment_failed_at'
            ]);
        });
    }
};
