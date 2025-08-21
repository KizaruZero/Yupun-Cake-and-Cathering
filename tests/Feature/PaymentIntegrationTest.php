<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Orders;
use App\Models\Products;
use App\Models\Category;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Mockery;

class PaymentIntegrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $product;
    protected $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
        $this->category = Category::factory()->create([
            'name' => 'Test Category'
        ]);

        $this->product = Products::factory()->create([
            'name' => 'Test Product',
            'price' => 100000,
            'category_id' => $this->category->id
        ]);

        $this->user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);

        // Set test environment variables
        config([
            'midtrans.server_key' => 'SB-Mid-server-test',
            'midtrans.client_key' => 'SB-Mid-client-test',
            'midtrans.is_production' => false,
        ]);
    }

    public function test_can_get_payment_config()
    {
        $response = $this->getJson('/api/payments/config');

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'client_key' => 'SB-Mid-client-test',
                        'is_production' => false,
                    ]
                ]);
    }

    public function test_can_create_payment_with_valid_data()
    {
        $this->actingAs($this->user, 'sanctum');

        $cartItems = [
            [
                'product_id' => $this->product->id,
                'quantity' => 2,
                'price' => 100000,
                'name' => $this->product->name
            ]
        ];

        $orderData = [
            'cart_items' => $cartItems,
            'requested_delivery_date' => now()->addDays(3)->format('Y-m-d'),
            'custom_order' => 'Test custom order'
        ];

        // Mock Midtrans Snap::getSnapToken
        $mockSnapToken = 'test-snap-token-123';
        
        // We'll mock the PaymentService instead of Midtrans directly
        $this->mock(PaymentService::class, function ($mock) use ($mockSnapToken) {
            $mock->shouldReceive('createSnapToken')
                 ->once()
                 ->andReturn([
                     'success' => true,
                     'snap_token' => $mockSnapToken,
                     'order_id' => 'ORDER-' . date('Ymd') . '-TEST123',
                     'total_price' => 200000,
                     'currency' => 'IDR'
                 ]);
        });

        $response = $this->postJson('/api/payments', $orderData);

        $response->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'message' => 'Payment token created successfully'
                ])
                ->assertJsonStructure([
                    'data' => [
                        'snap_token',
                        'order_id',
                        'total_price',
                        'currency',
                        'client_key',
                        'snap_url'
                    ]
                ]);

        // Verify order was created in database
        $this->assertDatabaseHas('orders', [
            'user_id' => $this->user->id,
            'total_price' => 200000,
            'status' => 'pending',
            'currency' => 'IDR'
        ]);
    }

    public function test_create_payment_requires_authentication()
    {
        $cartItems = [
            [
                'product_id' => $this->product->id,
                'quantity' => 1,
                'price' => 100000,
                'name' => $this->product->name
            ]
        ];

        $orderData = [
            'cart_items' => $cartItems,
            'requested_delivery_date' => now()->addDays(3)->format('Y-m-d')
        ];

        $response = $this->postJson('/api/payments', $orderData);

        $response->assertStatus(401)
                ->assertJson([
                    'success' => false,
                    'message' => 'Authentication required'
                ]);
    }

    public function test_create_payment_validates_required_fields()
    {
        $this->actingAs($this->user, 'sanctum');

        $response = $this->postJson('/api/payments', []);

        $response->assertStatus(422)
                ->assertJson([
                    'success' => false,
                    'message' => 'Validation failed'
                ])
                ->assertJsonValidationErrors([
                    'requested_delivery_date',
                    'cart_items'
                ]);
    }

    public function test_can_get_payment_status()
    {
        $this->actingAs($this->user, 'sanctum');

        // Create an order
        $order = Orders::create([
            'user_id' => $this->user->id,
            'order_id' => 'ORDER-TEST-123',
            'payment_method' => 'midtrans_snap',
            'status' => 'pending',
            'total_price' => 100000,
            'currency' => 'IDR',
            'order_date' => now(),
            'requested_delivery_date' => now()->addDays(3),
            'snap_token' => 'test-token',
            'payment_requested_at' => now()
        ]);

        // Mock PaymentService
        $this->mock(PaymentService::class, function ($mock) {
            $mock->shouldReceive('getPaymentStatus')
                 ->once()
                 ->andReturn([
                     'success' => true,
                     'order_id' => 'ORDER-TEST-123',
                     'status' => 'pending',
                     'transaction_status' => 'pending',
                     'fraud_status' => null,
                     'payment_type' => 'credit_card',
                     'gross_amount' => '100000'
                 ]);
        });

        $response = $this->getJson("/api/payments/{$order->order_id}/status");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true
                ])
                ->assertJsonStructure([
                    'data' => [
                        'order_id',
                        'status',
                        'transaction_status',
                        'payment_type',
                        'gross_amount'
                    ]
                ]);
    }

    public function test_can_cancel_pending_payment()
    {
        $this->actingAs($this->user, 'sanctum');

        // Create a pending order
        $order = Orders::create([
            'user_id' => $this->user->id,
            'order_id' => 'ORDER-TEST-456',
            'payment_method' => 'midtrans_snap',
            'status' => 'pending',
            'total_price' => 100000,
            'currency' => 'IDR',
            'order_date' => now(),
            'requested_delivery_date' => now()->addDays(3),
            'snap_token' => 'test-token',
            'payment_requested_at' => now()
        ]);

        // Mock PaymentService
        $this->mock(PaymentService::class, function ($mock) {
            $mock->shouldReceive('cancelPayment')
                 ->once()
                 ->andReturn([
                     'success' => true,
                     'message' => 'Payment cancelled successfully',
                     'order_id' => 'ORDER-TEST-456'
                 ]);
        });

        $response = $this->postJson("/api/payments/{$order->order_id}/cancel");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Payment cancelled successfully'
                ]);
    }

    public function test_cannot_cancel_paid_order()
    {
        $this->actingAs($this->user, 'sanctum');

        // Create a paid order
        $order = Orders::create([
            'user_id' => $this->user->id,
            'order_id' => 'ORDER-TEST-789',
            'payment_method' => 'midtrans_snap',
            'status' => 'paid',
            'total_price' => 100000,
            'currency' => 'IDR',
            'order_date' => now(),
            'requested_delivery_date' => now()->addDays(3),
            'snap_token' => 'test-token',
            'payment_requested_at' => now(),
            'payment_completed_at' => now()
        ]);

        $response = $this->postJson("/api/payments/{$order->order_id}/cancel");

        $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                    'message' => 'Cannot cancel paid order'
                ]);
    }

    public function test_webhook_processes_payment_notification()
    {
        // Create an order
        $order = Orders::create([
            'user_id' => $this->user->id,
            'order_id' => 'ORDER-TEST-WEBHOOK',
            'payment_method' => 'midtrans_snap',
            'status' => 'pending',
            'total_price' => 100000,
            'currency' => 'IDR',
            'order_date' => now(),
            'requested_delivery_date' => now()->addDays(3),
            'snap_token' => 'test-token',
            'payment_requested_at' => now()
        ]);

        // Mock PaymentService
        $this->mock(PaymentService::class, function ($mock) {
            $mock->shouldReceive('handleNotification')
                 ->once()
                 ->andReturn([
                     'success' => true,
                     'message' => 'Notification processed successfully',
                     'order_id' => 'ORDER-TEST-WEBHOOK',
                     'status' => 'paid'
                 ]);
        });

        $webhookData = [
            'order_id' => 'ORDER-TEST-WEBHOOK',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '100000.00',
            'transaction_id' => 'test-transaction-123',
            'payment_type' => 'credit_card'
        ];

        $response = $this->postJson('/api/webhooks/midtrans', $webhookData);

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Notification processed successfully'
                ]);
    }

    public function test_order_model_generates_unique_order_id()
    {
        $orderId1 = Orders::generateOrderId();
        $orderId2 = Orders::generateOrderId();

        $this->assertNotEquals($orderId1, $orderId2);
        $this->assertStringStartsWith('ORDER-', $orderId1);
        $this->assertStringStartsWith('ORDER-', $orderId2);
    }

    public function test_order_model_status_mapping()
    {
        $this->assertEquals('paid', Orders::mapMidtransStatus('settlement'));
        $this->assertEquals('paid', Orders::mapMidtransStatus('capture', 'accept'));
        $this->assertEquals('pending', Orders::mapMidtransStatus('capture', 'challenge'));
        $this->assertEquals('failed', Orders::mapMidtransStatus('capture', 'deny'));
        $this->assertEquals('failed', Orders::mapMidtransStatus('deny'));
        $this->assertEquals('cancelled', Orders::mapMidtransStatus('cancel'));
        $this->assertEquals('expired', Orders::mapMidtransStatus('expire'));
    }

    public function test_order_model_helper_methods()
    {
        $order = Orders::create([
            'user_id' => $this->user->id,
            'order_id' => 'ORDER-TEST-HELPERS',
            'payment_method' => 'midtrans_snap',
            'status' => 'pending',
            'total_price' => 100000,
            'currency' => 'IDR',
            'order_date' => now(),
            'requested_delivery_date' => now()->addDays(3)
        ]);

        $this->assertTrue($order->isPending());
        $this->assertFalse($order->isPaid());
        $this->assertFalse($order->isPaymentFailed());

        $order->update(['status' => 'paid']);
        $this->assertTrue($order->isPaid());
        $this->assertFalse($order->isPending());

        $order->update(['status' => 'failed']);
        $this->assertTrue($order->isPaymentFailed());
        $this->assertFalse($order->isPaid());
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}