<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'voucher_id',
        'voucher_code',
        'invoice_number',
        'receipt_number',
        'subtotal_amount',
        'discount_amount',
        'shipping_amount',
        'tax_amount',
        'total_amount',
        'delivery_type',
        'delivery_address',
        'payment_method',
        'payment_status',
        'proof_image',
        'assigned_to',
        'delivery_status',
        'status',
        'customer_rating',
        'customer_feedback',
        'customer_received_at',
    ];

    protected $casts = [
        'customer_received_at' => 'datetime',
        'subtotal_amount' => 'decimal:3',
        'discount_amount' => 'decimal:3',
        'shipping_amount' => 'decimal:3',
        'tax_amount' => 'decimal:3',
        'total_amount' => 'decimal:3',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }
}
