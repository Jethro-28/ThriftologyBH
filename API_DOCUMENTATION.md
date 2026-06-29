# ThriftologyBH - API Documentation

## Base URL
```
http://127.0.0.1:8000/api
```

## Authentication
All authenticated endpoints require:
- **Header**: `X-CSRF-TOKEN` (from meta tag)
- **Session**: Valid Laravel session cookie

## Response Format
All responses return JSON with the following structure:

### Success (200)
```json
{
  "success": true,
  "data": { ... }
}
```

### Error (4xx/5xx)
```json
{
  "error": "Error message",
  "message": "Validation errors or details"
}
```

---

## Public Endpoints

### Get All Products
```
GET /api/products
```

**Response**:
```json
{
  "sellProducts": [
    {
      "id": 1,
      "name": "Product Name",
      "description": "...",
      "price": 45.500,
      "category": "sell",
      "image": null,
      "created_at": "2026-04-21T...",
      "updated_at": "2026-04-21T..."
    }
  ],
  "biddingProducts": [
    {
      "id": 5,
      "name": "Auction Item",
      "description": "...",
      "starting_price": 25.000,
      "current_bid": 35.000,
      "category": "bid",
      "image": null,
      "auction_end_time": "2026-04-22T13:00:00",
      "created_at": "2026-04-21T...",
      "updated_at": "2026-04-21T..."
    }
  ]
}
```

### Get Single Product
```
GET /api/products/{id}
```

**Parameters**:
- `id` (integer, required) - Product ID

**Response**:
```json
{
  "id": 1,
  "name": "Classic Bahraini Abaya",
  "description": "Traditional black abaya with elegant embroidery details",
  "price": 45.500,
  "category": "sell",
  "image": null,
  "created_at": "2026-04-21T...",
  "updated_at": "2026-04-21T..."
}
```

---

## Authenticated Endpoints

### Get Current User
```
GET /api/user
```

**Headers**: Authorization required

**Response**:
```json
{
  "id": 1,
  "name": "Test User",
  "email": "test@example.com",
  "profile_photo_url": "...",
  "created_at": "2026-04-21T...",
  "email_verified_at": null
}
```

---

## Cart Endpoints

### Get Cart Items
```
GET /api/cart
```

**Headers**: Authorization required

**Response**:
```json
{
  "items": [
    {
      "id": 1,
      "user_id": 1,
      "product_id": 1,
      "quantity": 2,
      "created_at": "2026-04-21T...",
      "product": {
        "id": 1,
        "name": "Classic Bahraini Abaya",
        "price": 45.500,
        "image": null,
        "category": "sell"
      }
    }
  ],
  "total": 91.000
}
```

### Add to Cart
```
POST /api/cart/add
```

**Headers**: Authorization required, Content-Type: application/json

**Body**:
```json
{
  "product_id": 1,
  "quantity": 2
}
```

**Response**:
```json
{
  "success": true,
  "item": {
    "id": 1,
    "user_id": 1,
    "product_id": 1,
    "quantity": 2,
    "created_at": "2026-04-21T...",
    "updated_at": "2026-04-21T..."
  }
}
```

### Update Cart Item Quantity
```
PATCH /api/cart/{id}
```

**Headers**: Authorization required, Content-Type: application/json

**Parameters**:
- `id` (integer, required) - Cart item ID

**Body**:
```json
{
  "quantity": 3
}
```

**Response**:
```json
{
  "success": true,
  "item": {
    "id": 1,
    "user_id": 1,
    "product_id": 1,
    "quantity": 3,
    "updated_at": "2026-04-21T..."
  }
}
```

### Remove Cart Item
```
DELETE /api/cart/{id}
```

**Headers**: Authorization required

**Parameters**:
- `id` (integer, required) - Cart item ID

**Response**:
```json
{
  "success": true
}
```

### Clear Cart
```
POST /api/cart/clear
```

**Headers**: Authorization required

**Response**:
```json
{
  "success": true
}
```

---

## Checkout Endpoints

### Place Order
```
POST /api/checkout
```

**Headers**: Authorization required, Content-Type: multipart/form-data

**Body** (Form Data):
```
delivery_type: "delivery" | "pickup"
payment_method: "cash" | "benefitpay"
proof_image: <file> (required if payment_method === "benefitpay")
```

**Response**:
```json
{
  "success": true,
  "order": {
    "id": 1,
    "user_id": 1,
    "total_amount": 100.000,
    "delivery_type": "delivery",
    "payment_method": "cash",
    "proof_image": null,
    "status": "pending",
    "created_at": "2026-04-21T...",
    "items": [
      {
        "id": 1,
        "order_id": 1,
        "product_id": 1,
        "quantity": 2,
        "price": 45.500
      }
    ]
  }
}
```

**Errors**:
```json
{
  "error": "Cart is empty"
}
```

---

## Order Endpoints

### Get All Orders
```
GET /api/orders
```

**Headers**: Authorization required

**Response**:
```json
{
  "orders": [
    {
      "id": 1,
      "user_id": 1,
      "total_amount": 100.000,
      "delivery_type": "delivery",
      "payment_method": "cash",
      "proof_image": null,
      "status": "pending",
      "created_at": "2026-04-21T...",
      "items": [
        {
          "id": 1,
          "order_id": 1,
          "product_id": 1,
          "quantity": 2,
          "price": 45.500,
          "product": {
            "id": 1,
            "name": "Classic Bahraini Abaya",
            "image": null
          }
        }
      ]
    }
  ]
}
```

### Get Single Order
```
GET /api/orders/{id}
```

**Headers**: Authorization required

**Parameters**:
- `id` (integer, required) - Order ID

**Response**: Same as single order object from Get All Orders

---

## Bidding Endpoints

### Place Bid
```
POST /api/bid/{productId}
```

**Headers**: Authorization required, Content-Type: application/json

**Parameters**:
- `productId` (integer, required) - Product ID

**Body**:
```json
{
  "amount": 50.000
}
```

**Response**:
```json
{
  "success": true,
  "bid": {
    "id": 1,
    "user_id": 1,
    "product_id": 1,
    "amount": 50.000,
    "created_at": "2026-04-21T..."
  }
}
```

**Errors**:
```json
{
  "error": "Product is not an auction item"
}
```

```json
{
  "error": "Bid must be higher than current bid"
}
```

```json
{
  "error": "Auction has ended"
}
```

### Get User Bids
```
GET /api/my-bids
```

**Headers**: Authorization required

**Response**:
```json
{
  "bids": [
    {
      "id": 1,
      "user_id": 1,
      "product_id": 1,
      "amount": 50.000,
      "created_at": "2026-04-21T...",
      "product": {
        "id": 1,
        "name": "Rare Vintage Dress 1920s",
        "starting_price": 25.000,
        "current_bid": 50.000,
        "auction_end_time": "2026-04-22T13:00:00"
      }
    }
  ]
}
```

---

## Notification Endpoints

### Get Notifications
```
GET /api/notifications
```

**Headers**: Authorization required

**Response**:
```json
{
  "notifications": [
    {
      "id": 1,
      "user_id": 1,
      "message": "Your bid of BHD 50.000 has been placed!",
      "read": false,
      "created_at": "2026-04-21T14:30:00",
      "updated_at": "2026-04-21T14:30:00"
    }
  ],
  "unreadCount": 1
}
```

### Mark Notification as Read
```
PATCH /api/notifications/{id}/read
```

**Headers**: Authorization required

**Parameters**:
- `id` (integer, required) - Notification ID

**Response**:
```json
{
  "success": true
}
```

### Mark All Notifications as Read
```
POST /api/notifications/mark-all-as-read
```

**Headers**: Authorization required

**Response**:
```json
{
  "success": true
}
```

---

## Validation Rules

### Add to Cart
- `product_id`: required, exists in products table
- `quantity`: required, integer, min: 1

### Update Cart
- `quantity`: required, integer, min: 1

### Checkout
- `delivery_type`: required, in: ['pickup', 'delivery']
- `payment_method`: required, in: ['cash', 'benefitpay']
- `proof_image`: required if payment_method is 'benefitpay', image, max: 2MB

### Place Bid
- `amount`: required, numeric, min: 0

---

## Status Codes

| Code | Meaning |
|------|---------|
| 200 | Success |
| 400 | Bad Request / Validation Error |
| 401 | Unauthorized |
| 403 | Forbidden / Not Authorized |
| 404 | Not Found |
| 422 | Unprocessable Entity |
| 500 | Server Error |

---

## Rate Limiting

No rate limiting implemented in development. For production, add middleware:
```php
Route::middleware('throttle:60,1')->group(function () {
    // API routes
});
```

---

## CORS

CORS is handled by Laravel's default configuration. All requests from the same origin are allowed.

---

## Examples

### Example: Complete Checkout Flow

1. Get products
```
GET /api/products
```

2. Add product to cart
```
POST /api/cart/add
Body: {"product_id": 1, "quantity": 1}
```

3. Get cart
```
GET /api/cart
```

4. Checkout
```
POST /api/checkout
Body: {
  "delivery_type": "delivery",
  "payment_method": "cash"
}
```

5. Get orders
```
GET /api/orders
```

### Example: Bidding Flow

1. Get products
```
GET /api/products
```

2. Place bid
```
POST /api/bid/5
Body: {"amount": 50.000}
```

3. Get user bids
```
GET /api/my-bids
```

4. Get notifications
```
GET /api/notifications
```

---

## Notes

- All timestamps are in ISO 8601 format (UTC)
- All monetary values are in BHD (Bahraini Dinar)
- File uploads are stored in `storage/app/public`
- User authorization is enforced via policies
- Soft deletes are not implemented; deletions are permanent

---

**API Version**: 1.0  
**Last Updated**: April 21, 2026  
**Status**: Production Ready
