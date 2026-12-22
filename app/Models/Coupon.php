<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['coupon_batch_id', 'code', 'uses_count', 'used_at', 'order_id'];

    protected $casts = ['used_at' => 'datetime'];

    public function batch()
    {
        return $this->belongsTo(CouponBatch::class, 'coupon_batch_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /** True when this code has no uses left (unlimited codes never run out). */
    public function isExhausted(): bool
    {
        $limit = $this->batch->uses_per_code;
        return $limit !== null && $this->uses_count >= $limit;
    }

    /** Codes are stored upper-case; customers may type them any way. */
    public static function normalize(?string $input): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $input));
    }
}
