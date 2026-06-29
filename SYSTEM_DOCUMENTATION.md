# ThriftologyBH – Bahrain Dresses Online Order & Live Bidding System

## 🎯 Project Overview

ThriftologyBH is a complete **Single Page Application (SPA)** built with **Laravel**, **Inertia.js**, and **Vue 3** that enables users to:
- Browse and purchase authentic Bahraini dresses
- Participate in live bidding for exclusive items
- Manage shopping cart and checkout
- Track orders in real-time
- Receive notifications

## 🛠️ Technology Stack

- **Backend**: Laravel 13
- **Frontend**: Vue 3 with Inertia.js
- **UI**: Tailwind CSS
- **Database**: MySQL
- **Build Tool**: Vite

## 📁 Project Structure

```
app/
├── Http/
│   └── Controllers/
│       ├── ProductController.php
│       ├── CartController.php
│       ├── CheckoutController.php
│       ├── BiddingController.php
│       ├── OrderController.php
│       └── NotificationController.php
├── Models/
│   ├── User.php
│   ├── Product.php
│   ├── Cart.php
│   ├── Order.php
│   ├── OrderItem.php
│   ├── Bid.php
│   └── Notification.php
└── Policies/
    ├── CartPolicy.php
    ├── OrderPolicy.php
    └── NotificationPolicy.php

resources/js/
├── Components/
│   ├── Navbar.vue
│   ├── Footer.vue
│   ├── HeroSlider.vue
│   ├── ProductCard.vue
│   ├── BiddingCard.vue
│   ├── CartPage.vue
│   ├── CheckoutPage.vue
│   ├── TrackingPage.vue
│   ├── BiddingStatus.vue
│   └── NotificationDropdown.vue
└── Pages/
    └── LandingPage.vue

database/
├── migrations/
│   ├── create_products_table
│   ├── create_carts_table
│   ├── create_orders_table
│   ├── create_order_items_table
│   ├── create_bids_table
│   └── create_notifications_table
└── seeders/
    └── ProductSeeder.php

routes/
├── web.php (SPA routing)
└── api.php (API endpoints)
```

## 🗄️ Database Schema

### Products Table
```sql
- id (primary)
- name (string)
- description (text)
- price (decimal) - for sale items
- starting_price (decimal) - for auction items
- current_bid (decimal) - highest bid amount
- category (enum: 'sell', 'bid')
- image (string) - file path
- auction_end_time (datetime)
- timestamps
```

### Cart Table
```sql
- id (primary)
- user_id (foreign)
- product_id (foreign)
- quantity (integer)
- timestamps
```

### Orders Table
```sql
- id (primary)
- user_id (foreign)
- total_amount (decimal)
- delivery_type (enum: 'pickup', 'delivery')
- payment_method (enum: 'cash', 'benefitpay')
- proof_image (string) - for BenefitPay payments
- status (enum: 'pending', 'paid', 'preparing', 'out_for_delivery', 'completed')
- timestamps
```

### Order Items Table
```sql
- id (primary)
- order_id (foreign)
- product_id (foreign)
- quantity (integer)
- price (decimal) - price at time of purchase
- timestamps
```

### Bids Table
```sql
- id (primary)
- user_id (foreign)
- product_id (foreign)
- amount (decimal)
- timestamps
```

### Notifications Table
```sql
- id (primary)
- user_id (foreign)
- message (string)
- read (boolean)
- timestamps
```

## 🔄 API Endpoints

### Public Endpoints
- `GET /api/products` - Get all products
- `GET /api/products/{product}` - Get single product

### Authenticated Endpoints

#### Cart
- `GET /api/cart` - Get cart items
- `POST /api/cart/add` - Add to cart
- `PATCH /api/cart/{cart}` - Update quantity
- `DELETE /api/cart/{cart}` - Remove item
- `POST /api/cart/clear` - Clear cart

#### Checkout
- `POST /api/checkout` - Place order

#### Orders
- `GET /api/orders` - Get user orders
- `GET /api/orders/{order}` - Get order details

#### Bidding
- `POST /api/bid/{product}` - Place bid
- `GET /api/my-bids` - Get user's bids

#### Notifications
- `GET /api/notifications` - Get notifications
- `PATCH /api/notifications/{notification}/read` - Mark as read
- `POST /api/notifications/mark-all-as-read` - Mark all as read

## 🎨 Vue Components

### Navbar.vue
Dynamic navigation with:
- Logo/branding
- Navigation links (Home, Shop, Auction)
- Cart icon with item count
- Notifications dropdown
- User menu (Profile, Bidding Status, Order Tracking, Logout)
- Responsive design

### HeroSlider.vue
- Auto-rotating image carousel
- Navigation dots and arrows
- CTA buttons linking to Shop/Auction sections

### ProductCard.vue
- Product image
- Product name and description
- Price display
- Add to cart button (disabled for guests)

### BiddingCard.vue
- Product image
- Starting price and current bid
- Real-time countdown timer (HH:MM:SS)
- Bid input and submit button
- Auction ended state

### CartPage.vue
- Tabular display of cart items
- Quantity adjustment (+ / - buttons)
- Remove item functionality
- Order summary with subtotal, tax, shipping
- Proceed to checkout button

### CheckoutPage.vue
- Delivery method selection (Pickup/Home Delivery)
- Payment method selection (Cash/BenefitPay)
- Proof image upload (for BenefitPay)
- Order summary display
- Place order button

### TrackingPage.vue
- Orders list with order numbers and totals
- Timeline UI showing order status progression
- Status options: Pending → Paid → Preparing → Out for Delivery → Completed
- Item details for each order

### BiddingStatus.vue
- User's active bids
- Product images and bid amounts
- Current bid comparison
- Leading/Outbid status indicator
- Auction countdown for ongoing auctions

### NotificationDropdown.vue
- Notification list (scrollable)
- Unread notification count
- Mark individual notifications as read
- Mark all as read button
- Timestamps (e.g., "2m ago", "1h ago")

### Footer.vue
- Company information
- Quick links
- Customer service links
- Contact information
- Social media links

## 👤 User Roles

### Guest
- View landing page
- Browse products and auctions
- View product details
- Cannot add to cart or place bids
- Redirected to login when trying to add to cart or bid

### Customer (Authenticated)
- All guest features
- Add products to cart
- Update quantity in cart
- Proceed to checkout
- Select delivery and payment methods
- Place orders
- Participate in bidding
- View order tracking
- View bidding status
- Receive notifications

## 🔐 Authorization

Uses Laravel policies for authorization:
- **CartPolicy**: Users can only update/delete their own cart items
- **OrderPolicy**: Users can only view their own orders
- **NotificationPolicy**: Users can only mark their own notifications as read

## 🚀 Features

### Shopping System
- ✅ Browse products by category
- ✅ Add products to cart
- ✅ Update quantities
- ✅ Remove items
- ✅ Calculate totals with tax

### Checkout System
- ✅ Delivery method selection (Pickup/Home Delivery)
- ✅ Payment method selection (Cash on Delivery/BenefitPay)
- ✅ BenefitPay proof image upload
- ✅ Order confirmation

### Bidding System
- ✅ Real-time countdown timer
- ✅ Bid validation (must be higher than current bid)
- ✅ Auction expiration checks
- ✅ User bid history tracking

### Order Management
- ✅ Timeline-based order tracking
- ✅ Multiple status updates
- ✅ Order item details
- ✅ Delivery method display

### Notifications
- ✅ Notification list with timestamps
- ✅ Read/unread status tracking
- ✅ Mark individual notifications as read
- ✅ Mark all as read functionality

## 💻 Installation & Setup

### Prerequisites
- PHP 8.3+
- MySQL 5.7+
- Node.js 18+
- Composer

### Step 1: Clone and Setup
```bash
cd c:\xampp\htdocs\ThriftologyBH
composer install
npm install
```

### Step 2: Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` with your database credentials:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_thriftologybh
DB_USERNAME=root
DB_PASSWORD=
```

### Step 3: Database Setup
```bash
php artisan migrate
php artisan db:seed
```

### Step 4: Build Assets
```bash
npm run build
```

### Step 5: Serve Application
```bash
php artisan serve
```

Visit `http://127.0.0.1:8000` in your browser.

## 🧪 Testing

### Sample Credentials
- **Email**: test@example.com
- **Password**: password (set in UserFactory)

### Sample Products
The seeder creates:
- 4 products for sale
- 4 products for auction with countdown timers

## 🎯 User Flow

### As a Guest:
1. Land on landing page
2. View products and auctions
3. Click "Login to Order" or "Login to Bid"
4. Redirected to login page

### As a Customer:
1. Land on landing page
2. Browse products/auctions
3. Add product to cart or place bid
4. View cart
5. Proceed to checkout
6. Select delivery and payment method
7. Place order
8. View order tracking
9. Monitor auction status in bidding status page
10. Receive notifications

## 🌐 Responsive Design

- **Mobile**: 1 column grid
- **Tablet**: 2 column grid
- **Desktop**: 4 column grid

All components are fully responsive using Tailwind CSS utility classes.

## 🎨 Design System

### Color Palette
- Primary: Pink (500-600)
- Secondary: Purple (500-600)
- Gradients: Pink → Purple → Pink combinations
- Neutral: Gray shades

### Typography
- Headings: Bold with gradient effects
- Body: Clean, readable sans-serif (Figtree)
- Emphasis: Font weights for hierarchy

## 📝 Notes

- **No AppLayout**: The application uses a custom layout with Navbar and Footer
- **Full SPA**: All navigation happens without page reload
- **Stateless API**: All endpoints return JSON responses
- **Authorization**: Policies ensure users can only access/modify their own data
- **Session**: Inertia.js handles user authentication state

## 🔧 Troubleshooting

### Assets Not Loading
```bash
npm run build
```

### Database Issues
```bash
php artisan migrate:fresh --seed
```

### Cache Issues
```bash
php artisan cache:clear
php artisan config:clear
```

## 📞 Support

For issues or feature requests, refer to the project documentation or contact the development team.

---

**Version**: 1.0.0  
**Last Updated**: April 21, 2026  
**Status**: Production Ready
