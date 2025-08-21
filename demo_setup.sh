#!/bin/bash

# Demo Setup Script for Midtrans Payment Integration
# This script sets up sample data and demonstrates the payment flow

echo "🚀 Setting up Midtrans Payment Integration Demo..."

# Check if .env exists
if [ ! -f .env ]; then
    echo "❌ .env file not found. Please copy .env.example to .env and configure it first."
    exit 1
fi

# Check if Midtrans keys are configured
if ! grep -q "MIDTRANS_SERVER_KEY=SB-Mid-server-" .env; then
    echo "⚠️  Warning: Midtrans server key not configured in .env"
    echo "Please update MIDTRANS_SERVER_KEY with your sandbox server key"
fi

if ! grep -q "MIDTRANS_CLIENT_KEY=SB-Mid-client-" .env; then
    echo "⚠️  Warning: Midtrans client key not configured in .env"
    echo "Please update MIDTRANS_CLIENT_KEY with your sandbox client key"
fi

echo "📦 Installing dependencies..."
composer install --no-dev --optimize-autoloader
npm install

echo "🗄️  Setting up database..."
php artisan migrate --force

echo "🌱 Seeding sample data..."
php artisan tinker --execute="
// Create sample categories
\$electronics = App\Models\Category::create(['name' => 'Electronics']);
\$clothing = App\Models\Category::create(['name' => 'Clothing']);
\$books = App\Models\Category::create(['name' => 'Books']);

// Create sample products
App\Models\Products::create([
    'name' => 'Smartphone',
    'description' => 'Latest Android smartphone with great features',
    'price' => 2500000,
    'category_id' => \$electronics->id,
    'stock' => 10,
    'image' => 'smartphone.jpg'
]);

App\Models\Products::create([
    'name' => 'Laptop',
    'description' => 'High-performance laptop for work and gaming',
    'price' => 8500000,
    'category_id' => \$electronics->id,
    'stock' => 5,
    'image' => 'laptop.jpg'
]);

App\Models\Products::create([
    'name' => 'T-Shirt',
    'description' => 'Comfortable cotton t-shirt',
    'price' => 150000,
    'category_id' => \$clothing->id,
    'stock' => 20,
    'image' => 'tshirt.jpg'
]);

App\Models\Products::create([
    'name' => 'Programming Book',
    'description' => 'Learn modern web development',
    'price' => 350000,
    'category_id' => \$books->id,
    'stock' => 15,
    'image' => 'book.jpg'
]);

// Create test user
\$user = App\Models\User::create([
    'name' => 'Demo User',
    'email' => 'demo@example.com',
    'password' => bcrypt('password'),
    'email_verified_at' => now()
]);

echo 'Sample data created successfully!';
"

echo "🎨 Building frontend assets..."
npm run build

echo "✅ Demo setup complete!"
echo ""
echo "🎯 Next steps:"
echo "1. Configure your Midtrans credentials in .env:"
echo "   MIDTRANS_SERVER_KEY=SB-Mid-server-your-sandbox-server-key"
echo "   MIDTRANS_CLIENT_KEY=SB-Mid-client-your-sandbox-client-key"
echo ""
echo "2. Start the development server:"
echo "   php artisan serve"
echo ""
echo "3. Access the application at: http://localhost:8000"
echo ""
echo "4. Test credentials:"
echo "   Email: demo@example.com"
echo "   Password: password"
echo ""
echo "5. For webhook testing, expose your local server:"
echo "   ngrok http 8000"
echo "   Then configure webhook URL in Midtrans Dashboard"
echo ""
echo "🧪 Test payment scenarios:"
echo "   Success Card: 4811 1111 1111 1114"
echo "   Challenge Card: 4411 1111 1111 1118"
echo "   Failure Card: 4911 1111 1111 1113"
echo ""
echo "📖 For more information, check the README.md file"
