<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CouponBatch extends Model
{
    protected $fillable = [
        'name', 'prefix', 'discount_type', 'discount_value',
        'max_discount', 'min_order', 'expires_at', 'uses_per_code', 'once_per_customer', 'is_active', 'notes',
    ];

    protected $casts = [
        'discount_value' => 'float',
        'max_discount' => 'float',
        'min_order' => 'float',
        'expires_at' => 'date',
        'uses_per_code' => 'integer',
        'once_per_customer' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function coupons()
    {
        return $this->hasMany(Coupon::class);
    }

    public function getDiscountLabelAttribute(): string
    {
        if ($this->discount_type === 'percent') {
            $label = rtrim(rtrim(number_format($this->discount_value, 2), '0'), '.') . '% off';
            if ($this->max_discount) {
                $label .= ' (max Rs. ' . number_format($this->max_discount) . ')';
            }
            return $label;
        }
        return 'Rs. ' . number_format($this->discount_value) . ' off';
    }

    public function getUsesLabelAttribute(): string
    {
        if ($this->uses_per_code === null) {
            $label = 'Unlimited uses per code';
        } else {
            $label = $this->uses_per_code === 1 ? 'Single use' : $this->uses_per_code . ' uses per code';
        }
        return $this->once_per_customer ? $label . ', once per customer' : $label;
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->endOfDay()->isPast();
    }

    /** Discount in rupees for the given subtotal (never more than the subtotal). */
    public function discountFor(float $subtotal): float
    {
        if ($this->discount_type === 'percent') {
            $discount = $subtotal * $this->discount_value / 100;
            if ($this->max_discount) {
                $discount = min($discount, $this->max_discount);
            }
        } else {
            $discount = $this->discount_value;
        }
        return (float) round(min($discount, $subtotal));
    }
}
