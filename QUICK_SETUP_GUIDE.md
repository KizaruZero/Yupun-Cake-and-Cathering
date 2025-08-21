# Quick Setup Guide for Midtrans Integration

## 🚀 Immediate Steps to Fix Your Issues

### 1. Fix the 419 CSRF Error for Webhooks ✅

I've already updated `bootstrap/app.php` to exclude webhook routes from CSRF verification. The webhook URL should now work:

**Webhook URL for Midtrans Dashboard:**

```
https://54390c45c650.ngrok-free.app/api/webhooks/midtrans
```

### 2. Update Your Environment Configuration

Update your `.env` file with your actual Midtrans credentials:

```env
MIDTRANS_SERVER_KEY=SB-Mid-server-your-actual-sandbox-server-key
MIDTRANS_CLIENT_KEY=SB-Mid-client-your-actual-sandbox-client-key
MIDTRANS_IS_PRODUCTION=false
```

### 3. Configure Midtrans Dashboard

1. Go to [Midtrans Dashboard](https://dashboard.sandbox.midtrans.com/)
2. Navigate to **Settings → Configuration**
3. Set these URLs:
    - **Payment Notification URL**: `https://54390c45c650.ngrok-free.app/api/webhooks/midtrans`
    - **Finish Redirect URL**: `https://54390c45c650.ngrok-free.app/payment-result`
    - **Unfinish Redirect URL**: `https://54390c45c650.ngrok-free.app/payment-result`
    - **Error Redirect URL**: `https://54390c45c650.ngrok-free.app/payment-result`

### 4. Test the Integration

#### A. Test Webhook (Optional)

Run the test script to verify webhook is working:

```bash
php test_webhook.php
```

#### B. Test Payment Flow

1. **Start your Laravel server:**

    ```bash
    php artisan serve
    ```

2. **Access your application:**

    ```
    https://54390c45c650.ngrok-free.app/cart
    ```

3. **Add items to cart and checkout:**

    - The checkout process now uses Midtrans instead of manual payment
    - No more payment proof upload required
    - Snap payment popup will appear automatically

4. **Test with sandbox cards:**
    - **Success**: `4811 1111 1111 1114` (CVV: 123, Exp: 12/25)
    - **Challenge**: `4411 1111 1111 1118` (CVV: 123, Exp: 12/25)
    - **Failure**: `4911 1111 1111 1113` (CVV: 123, Exp: 12/25)

## 🔧 What I Changed

### Backend Changes:

1. ✅ **Fixed CSRF issue** - Excluded webhook routes from CSRF verification
2. ✅ **Updated PaymentService** - Removed duplicate signature verification
3. ✅ **Fixed Midtrans response handling** - Properly handle API responses

### Frontend Changes:

1. ✅ **Updated CartView.vue** - Replaced manual payment with Midtrans integration
2. ✅ **Removed payment proof upload** - No longer needed with Midtrans
3. ✅ **Added payment result page** - Users see payment status after completion

### Flow Changes:

```
Old Flow: Cart → Upload Payment Proof → Manual Processing
New Flow: Cart → Midtrans Snap Popup → Automatic Status Update
```

## 🎯 Expected Behavior

### When You Checkout:

1. Click "Proceed to Payment" button
2. System creates order and generates Snap token
3. **Midtrans Snap popup appears automatically**
4. Choose payment method in popup (cards, bank transfer, e-wallets)
5. Complete payment
6. Automatic redirect to payment result page
7. Webhook updates order status in background

### Webhook Processing:

-   Midtrans sends notifications to your webhook URL
-   System verifies signature and updates order status
-   No 419 errors (CSRF excluded)
-   All interactions logged for debugging

## 🐛 Troubleshooting

### If Snap Popup Doesn't Appear:

1. Check browser console for JavaScript errors
2. Verify Midtrans credentials in `.env`
3. Ensure ngrok tunnel is active
4. Check network tab for API call responses

### If Webhook Still Gets 419:

1. Clear Laravel cache: `php artisan config:clear`
2. Restart Laravel server
3. Verify the webhook URL in Midtrans dashboard

### If Payment Creation Fails:

1. Check Laravel logs: `tail -f storage/logs/laravel.log`
2. Verify database migration was successful
3. Ensure user is authenticated

## 📞 Quick Support

**Common Issues:**

-   **"Payment system not ready"** → Check Midtrans credentials
-   **"Failed to create payment"** → Check Laravel logs for detailed error
-   **"Snap popup not opening"** → Check browser console and network tab

The integration is now ready! The Snap payment popup should appear when you checkout from the cart.
