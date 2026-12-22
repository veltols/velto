<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'order_number',
        'customer_name',
        'email',
        'phone',
        'shipping_address',
        'city',
        'postal_code',
        'subtotal',
        'shipping_cost',
        'coupon_code',
        'discount_amount',
        'total',
        'status',
        'payment_method',
        'payment_status',
        'advance_amount',
        'admin_notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'advance_amount' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::updating(function ($order) {
            if ($order->isDirty('status')) {
                $oldStatus = $order->getOriginal('status');
                $newStatus = $order->status;

                // When order is cancelled, restock variant quantities
                if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                    $order->restockItems();
                    $order->releaseCoupon();
                }

                // If a cancelled order is reopened, deduct stock again
                if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                    $order->reduceItemsStock();
                    $order->reclaimCoupon();
                }
            }
        });

        static::deleted(function ($order) {
            // If deleted while not cancelled, restock items
            if ($order->status !== 'cancelled') {
                $order->restockItems();
                $order->releaseCoupon();
            }
        });
    }

    /** A cancelled or deleted order gives its promo code back so it can be used again. */
    public function releaseCoupon()
    {
        if ((string) $this->coupon_code === '') {
            return;
        }
        $coupon = Coupon::where('code', $this->coupon_code)->where('uses_count', '>', 0)->first();
        if (!$coupon) {
            return;
        }
        $coupon->uses_count -= 1;
        if ($coupon->uses_count === 0) {
            $coupon->used_at = null;
            $coupon->order_id = null;
        }
        $coupon->save();
    }

    /** Re-opening a cancelled order takes its code again, if nobody else used it meanwhile. */
    public function reclaimCoupon()
    {
        if ((string) $this->coupon_code === '') {
            return;
        }
        $coupon = Coupon::with('batch')->where('code', $this->coupon_code)->first();
        if (!$coupon || $coupon->isExhausted()) {
            return;
        }
        $coupon->update(['uses_count' => $coupon->uses_count + 1, 'used_at' => now(), 'order_id' => $this->id]);
    }

    public function restockItems()
    {
        $this->loadMissing('items.variant');
        foreach ($this->items as $item) {
            if ($item->variant) {
                $item->variant->increment('stock_quantity', $item->quantity);
            }
        }
    }

    public function reduceItemsStock()
    {
        $this->loadMissing('items.variant');
        foreach ($this->items as $item) {
            if ($item->variant) {
                $item->variant->decrement('stock_quantity', $item->quantity);
            }
        }
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
