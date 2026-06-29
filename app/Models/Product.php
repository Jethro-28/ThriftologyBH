<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'starting_price',
        'current_bid',
        'category',
        'image',
        'sizes',
        'quantity',
        'auction_end_time',
        'auction_winner_id',
        'auction_processed_at',
    ];

    protected $casts = [
        'sizes' => 'array',
        'quantity' => 'integer',
        'auction_end_time' => 'datetime',
        'auction_processed_at' => 'datetime',
    ];

    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    public function bids()
    {
        return $this->hasMany(Bid::class);
    }

    public function auctionWinner()
    {
        return $this->belongsTo(User::class, 'auction_winner_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
