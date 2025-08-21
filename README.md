# Laravel + Vue E-commerce with Midtrans Payment Integration

A modern e-commerce application built with Laravel backend and Vue.js frontend, featuring integrated Midtrans Snap payment gateway for secure online transactions.

## Features

- **Modern Tech Stack**: Laravel 11 + Vue 3 + Inertia.js + Tailwind CSS
- **Secure Payments**: Midtrans Snap integration with comprehensive webhook handling
- **Product Management**: Categories, products, and inventory management
- **Order Processing**: Complete order lifecycle with payment tracking
- **User Authentication**: Sanctum-based authentication system
- **Admin Panel**: Filament-powered admin interface
- **Responsive Design**: Mobile-first design with Tailwind CSS
- **Real-time Updates**: Payment status updates via webhooks

## Payment Integration

This application integrates with **Midtrans Snap** payment gateway, supporting:
- Credit/Debit Cards
- Bank Transfer (Virtual Account)
- E-wallets (GoPay, OVO, DANA, etc.)
- Over-the-counter payments (Indomaret, Alfamart)
- Installment payments

### Payment Flow
1. Customer adds products to cart
2. Initiates checkout with delivery details
3. System creates order and generates Snap token
4. Customer completes payment via Snap popup
5. Webhook updates order status in real-time
6. Order proceeds to fulfillment

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Installation & Setup

### Prerequisites

- PHP 8.2 or higher
- Composer
- Node.js & npm
- SQLite (or your preferred database)

### Installation Steps

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd <project-directory>
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install Node.js dependencies**
   ```bash
   npm install
   ```

4. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

5. **Configure Midtrans credentials**
   
   Update your `.env` file with Midtrans sandbox credentials:
   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-your-sandbox-server-key
   MIDTRANS_CLIENT_KEY=SB-Mid-client-your-sandbox-client-key
   MIDTRANS_IS_PRODUCTION=false
   ```

   **How to get Midtrans credentials:**
   - Register at [Midtrans Sandbox](https://account.midtrans.com/register)
   - Go to Settings → Access Keys
   - Copy your Sandbox Server Key and Client Key

6. **Database setup**
   ```bash
   php artisan migrate
   php artisan db:seed  # Optional: seed with sample data
   ```

7. **Build frontend assets**
   ```bash
   npm run build  # For production
   # or
   npm run dev    # For development with hot reload
   ```

8. **Start the application**
   ```bash
   php artisan serve
   ```

   The application will be available at `http://localhost:8000`

### Webhook Configuration

For local development, you'll need to expose your local server to receive webhooks:

1. **Using ngrok (recommended)**
   ```bash
   ngrok http 8000
   ```

2. **Configure webhook URL in Midtrans Dashboard**
   - Go to Settings → Configuration
   - Set Payment Notification URL to: `https://your-ngrok-url.ngrok.io/api/webhooks/midtrans`
   - Set Finish/Unfinish/Error URLs to your frontend URLs

3. **Alternative: Use cloudflared**
   ```bash
   cloudflared tunnel --url http://localhost:8000
   ```

## API Documentation

### Authentication Endpoints

- `POST /register` - Register new user
- `POST /login` - User login
- `POST /logout` - User logout

### Payment Endpoints

- `GET /api/payments/config` - Get Midtrans configuration
- `POST /api/payments` - Create payment transaction
- `GET /api/payments/{orderId}/status` - Get payment status
- `POST /api/payments/{orderId}/cancel` - Cancel payment
- `POST /api/webhooks/midtrans` - Midtrans webhook endpoint

### Product Endpoints

- `GET /api/products` - Get all products
- `GET /api/products/popular` - Get popular products
- `GET /api/product/{id}` - Get product details
- `GET /api/category/{id}` - Get products by category

### Order Endpoints

- `POST /api/orders` - Create order (legacy)
- `GET /api/order/history` - Get user's order history

## Testing

### Running Tests

```bash
# Run all tests
php artisan test

# Run specific test
php artisan test tests/Feature/PaymentIntegrationTest.php

# Run tests with coverage
php artisan test --coverage
```

### Postman Collection

Import the included `postman_collection.json` for comprehensive API testing:

1. Import collection into Postman
2. Set environment variables:
   - `base_url`: Your application URL
   - `midtrans_server_key`: Your Midtrans server key
3. Run authentication requests first to get auth token
4. Test payment flows and webhook scenarios

### Test Payment Scenarios

**Sandbox Test Cards:**
- Success: `4811 1111 1111 1114`
- Challenge: `4411 1111 1111 1118`
- Failure: `4911 1111 1111 1113`

**Test Virtual Account:**
- BCA VA: Use any 16-digit number
- BNI VA: Use any 16-digit number

## Architecture & Code Structure

### Backend Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── PaymentController.php      # Payment operations
│   │   ├── OrderController.php        # Order management
│   │   └── ProductController.php      # Product operations
│   └── Middleware/
│       └── VerifyMidtransSignature.php # Webhook security
├── Models/
│   ├── Orders.php                     # Enhanced order model
│   ├── OrderItems.php                 # Order line items
│   └── Products.php                   # Product model
└── Services/
    └── PaymentService.php             # Midtrans integration logic
```

### Frontend Structure

```
resources/js/
├── Components/
│   └── Payment/
│       ├── MidtransSnapButton.vue     # Payment button component
│       └── PaymentStatus.vue          # Payment status display
├── services/
│   └── paymentService.js              # Payment API client
└── Pages/                             # Inertia.js pages
```

### Database Schema

**Orders Table Fields:**
- `order_id` - Unique payment gateway identifier
- `midtrans_transaction_id` - Midtrans transaction ID
- `midtrans_transaction_status` - Current transaction status
- `snap_token` - Snap payment token
- `midtrans_*_payload` - Audit trail of API interactions
- `payment_*_at` - Payment lifecycle timestamps

## Payment Status Flow

```
created → pending → paid → processing → ready → completed
    ↓         ↓        ↓
cancelled  expired  failed
    ↓         ↓        ↓
          refunded
```

**Status Descriptions:**
- `created`: Order created, payment not initiated
- `pending`: Payment initiated, awaiting completion
- `paid`: Payment successful, order confirmed
- `failed`: Payment failed or denied
- `cancelled`: Payment cancelled by user
- `expired`: Payment session expired
- `refunded`: Payment refunded

## Security Features

### Webhook Security
- SHA512 signature verification
- Request origin validation
- Idempotent webhook processing
- Secure payload logging

### Data Protection
- Server key never exposed to frontend
- Encrypted sensitive data storage
- Input validation and sanitization
- CSRF protection on all forms

## Production Deployment

### Environment Configuration

```env
MIDTRANS_SERVER_KEY=Mid-server-your-production-server-key
MIDTRANS_CLIENT_KEY=Mid-client-your-production-client-key
MIDTRANS_IS_PRODUCTION=true
```

### Security Checklist

- [ ] Update Midtrans to production credentials
- [ ] Configure proper webhook URLs
- [ ] Enable HTTPS for all endpoints
- [ ] Set up proper logging and monitoring
- [ ] Configure rate limiting
- [ ] Set up backup procedures
- [ ] Test all payment scenarios

### Performance Optimization

- Use Redis for caching
- Implement queue workers for webhook processing
- Optimize database queries
- Enable Laravel Octane for better performance
- Set up CDN for static assets

## Troubleshooting

### Common Issues

**Payment Creation Fails**
- Check Midtrans credentials in `.env`
- Verify network connectivity to Midtrans API
- Check application logs for detailed error messages

**Webhook Not Received**
- Ensure webhook URL is accessible publicly
- Check Midtrans dashboard webhook configuration
- Verify signature validation is working
- Check server logs for webhook requests

**Frontend Payment Button Not Working**
- Verify Snap.js is loading correctly
- Check browser console for JavaScript errors
- Ensure client key is correctly configured
- Test with different browsers

### Debug Mode

Enable debug logging by setting in `.env`:
```env
LOG_LEVEL=debug
MIDTRANS_DEBUG=true
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests for new functionality
5. Ensure all tests pass
6. Submit a pull request

## Support

For issues related to:
- **Midtrans Integration**: Check [Midtrans Documentation](https://docs.midtrans.com/)
- **Laravel Framework**: See [Laravel Documentation](https://laravel.com/docs)
- **Vue.js Frontend**: Refer to [Vue.js Guide](https://vuejs.org/guide/)

## Changelog

### v1.0.0
- Initial release with Midtrans Snap integration
- Complete payment flow implementation
- Webhook handling and signature verification
- Vue.js payment components
- Comprehensive test suite

## License

<<<<<<< Current (Your changes)
The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
=======
This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Acknowledgments

- [Midtrans](https://midtrans.com/) for the payment gateway integration
- [Laravel](https://laravel.com/) for the robust backend framework
- [Vue.js](https://vuejs.org/) for the reactive frontend framework
- [Tailwind CSS](https://tailwindcss.com/) for the utility-first CSS framework
>>>>>>> Incoming (Background Agent changes)
