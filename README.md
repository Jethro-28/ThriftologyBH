# ThriftologyBH - Bahrain Dresses Online Order & Live Bidding System

> **A complete, production-ready Single Page Application (SPA) for e-commerce and live bidding**

## 🎯 Project Overview

ThriftologyBH is a sophisticated, full-stack web application that combines online shopping and live auction bidding for traditional Bahraini dresses. Built with modern technologies, it provides a seamless user experience with real-time bidding, shopping cart management, order tracking, and secure checkout.

### Key Highlights
- ✅ **Full SPA** - No page reloads, smooth navigation
- ✅ **Real-time Bidding** - Live auction with countdown timers
- ✅ **E-commerce Ready** - Complete shopping cart and checkout
- ✅ **Production Grade** - Security, validation, authorization policies
- ✅ **Responsive Design** - Mobile, tablet, and desktop optimized
- ✅ **Premium UI** - Gradient color scheme, smooth animations

---

## 🚀 Quick Start

### Prerequisites
- PHP 8.3+
- Composer
- Node.js & npm
- MySQL 5.7+
- XAMPP or similar PHP server

### Installation

```bash
# Navigate to project
cd c:\xampp\htdocs\ThriftologyBH

# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Database setup
php artisan migrate
php artisan db:seed

# Build assets
npm run build

# Start server
php artisan serve --host=127.0.0.1 --port=8000
```

### Access Application
- **URL**: `http://127.0.0.1:8000`
- **Test Email**: `test@example.com`
- **Test Password**: `password`

---

## 📚 Documentation

### Core Documentation
1. **[BUILD_SUMMARY.md](BUILD_SUMMARY.md)** - Complete project overview and statistics
2. **[SYSTEM_DOCUMENTATION.md](SYSTEM_DOCUMENTATION.md)** - Detailed system guide
3. **[API_DOCUMENTATION.md](API_DOCUMENTATION.md)** - Complete API reference
4. **[QUICK_START.md](QUICK_START.md)** - Quick reference guide
5. **[COMPONENT_CHECKLIST.md](COMPONENT_CHECKLIST.md)** - All built components
6. **[DEPLOYMENT_CHECKLIST.md](DEPLOYMENT_CHECKLIST.md)** - Deployment verification

---

## 🏗️ Architecture

### Tech Stack
| Component | Technology | Version |
|-----------|-----------|---------|
| Backend | Laravel | 13.0 |
| Frontend | Vue.js | 3.3+ |
| SPA Framework | Inertia.js | 2.0+ |
| Styling | Tailwind CSS | 3.4+ |
| Database | MySQL | 5.7+ |
| Build Tool | Vite | 8.0+ |
| Authentication | Jetstream + Sanctum | Latest |

---

## ✨ Features

### Shopping System ✅
- Browse products by category (Sell/Auction)
- Add/remove items from cart
- Update item quantities
- Calculate totals with tax and shipping
- Persistent cart state

### Checkout System ✅
- Select delivery method (Pickup/Home Delivery)
- Choose payment method (Cash/BenefitPay)
- Upload payment proof for BenefitPay
- Order confirmation

### Live Bidding ✅
- Real-time countdown timers (HH:MM:SS)
- Place bids with validation
- Track user's active bids
- Leading/Outbid indicators
- Auction expiration handling

### Order Management ✅
- View all user orders
- Timeline-based status tracking (5 stages)
- Order item details with images
- Delivery information

### Notifications ✅
- Real-time notifications
- Unread count badge
- Mark individual/all as read
- Relative timestamps

---

## 🔒 Security Features

- ✅ CSRF token protection
- ✅ SQL injection prevention (Eloquent ORM)
- ✅ XSS protection (Vue escaping)
- ✅ Authorization policies
- ✅ File upload validation
- ✅ Password hashing (bcrypt)
- ✅ Session-based authentication

---

## 📱 Responsive Design

**Mobile (< 640px)** - 1-column grid, touch-friendly  
**Tablet (640px - 1024px)** - 2-column grid  
**Desktop (> 1024px)** - 4-column grid with hover effects

---

## 🔌 API Endpoints (20+)

**Public**: GET `/api/products`, GET `/api/products/{id}`  
**Cart**: Add, update, remove, clear cart items  
**Checkout**: Place orders with delivery & payment options  
**Orders**: Get user's orders and order details  
**Bidding**: Place bids and track user's bids  
**Notifications**: Get, mark as read, mark all as read

---

## 📊 Statistics

- **Models**: 7
- **Controllers**: 6
- **Policies**: 3
- **Migrations**: 6
- **Vue Components**: 11
- **API Endpoints**: 20+
- **Lines of Code**: 3000+

---

## 🎨 Design System

**Colors**: Pink, Purple, Peach gradients  
**Font**: Figtree sans-serif  
**Layout**: Responsive grid system  
**Animations**: Smooth transitions and hover effects

---

## 🚀 Development

```bash
# Start Laravel server
php artisan serve --host=127.0.0.1 --port=8000

# Start Vite dev server (in another terminal)
npm run dev

# Build for production
npm run build
```

---

## 📁 Project Structure

```
app/Http/Controllers/        # 6 controllers (Product, Cart, Checkout, Bidding, Order, Notification)
app/Models/                  # 7 models (User, Product, Cart, Order, OrderItem, Bid, Notification)
app/Policies/                # 3 policies (Cart, Order, Notification)
resources/js/Components/     # 11 Vue components
resources/js/Pages/          # Main SPA page (LandingPage)
routes/api.php              # 20+ API endpoints
routes/web.php              # 5 SPA routes
database/migrations/         # 6 database tables
database/seeders/            # Sample data (8 products)
```

---

## 🐛 Troubleshooting

**Server won't start**: Check if port 8000 is in use or restart server  
**Database error**: Run `php artisan migrate:fresh --seed`  
**Asset issues**: Run `npm run build` and clear cache  
**Auth issues**: Clear sessions and restart server

---

## ✅ Status

**Status**: ✅ **COMPLETE & PRODUCTION READY**

**Built**: April 21, 2026  
**Version**: 1.0.0

---

For complete documentation, see the accompanying markdown files in the project root.

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
