<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'created_by',
        'name',
        'code',
        'type',
        'value',
        'title',
        'discount_type',
        'discount_value',
        'minimum_spend',
        'maximum_discount',
        'usage_limit',
        'per_customer_limit',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:3',
        'discount_value' => 'decimal:3',
        'minimum_spend' => 'decimal:3',
        'maximum_discount' => 'decimal:3',
        'usage_limit' => 'integer',
        'per_customer_limit' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function userVouchers()
    {
        return $this->hasMany(UserVoucher::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function ($nested) {
                $nested->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($nested) {
                $nested->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });
    }

    public function isAvailable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->usage_limit !== null && $this->userVouchers()->whereNotNull('used_at')->count() >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal < (float) $this->minimum_spend) {
            return 0;
        }

        $discount = $this->type === 'percent'
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->maximum_discount !== null) {
            $discount = min($discount, (float) $this->maximum_discount);
        }

        return round(min($discount, $subtotal), 3);
    }
}
