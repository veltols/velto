<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Support\Facades\Session;

class CouponService
{
    public const SESSION_KEY = 'coupon_code';

    /**
     * Check a code against a subtotal.
     *
     * @return array{ok: bool, message: string, coupon: ?Coupon, discount: float}
     */
    public static function check(?string $input, float $subtotal, ?string $phone = null): array
    {
        $fail = fn (string $message) => ['ok' => false, 'message' => $message, 'coupon' => null, 'discount' => 0.0];

        $code = Coupon::normalize($input);
        if ($code === '') {
            return $fail('Please enter a promo code.');
        }

        $coupon = Coupon::with('batch')->where('code', $code)->first();
        if (!$coupon || !$coupon->batch || !$coupon->batch->is_active) {
            return $fail('This promo code is not valid.');
        }
        if ($coupon->isExhausted()) {
            return $fail($coupon->batch->uses_per_code === 1 ? 'This promo code has already been used.' : 'This promo code has reached its usage limit.');
        }
        if ($coupon->batch->isExpired()) {
            return $fail('This promo code has expired.');
        }
        if ($coupon->batch->min_order && $subtotal < $coupon->batch->min_order) {
            return $fail('This code needs an order of at least Rs. ' . number_format($coupon->batch->min_order) . '.');
        }

        if ($phone && $coupon->batch->once_per_customer && self::phoneAlreadyUsed($coupon, self::normalizePhone($phone))) {
            return $fail('This promo code has already been used with this phone number.');
        }

        $discount = $coupon->batch->discountFor($subtotal);
        if ($discount <= 0) {
            return $fail('This promo code is not valid.');
        }

        return ['ok' => true, 'message' => 'Promo code applied.', 'coupon' => $coupon, 'discount' => $discount];
    }

    /** Same 03XXXXXXXXX format the checkout saves on orders. */
    public static function normalizePhone(string $phone): string
    {
        $p = preg_replace('/[^\d+]/', '', trim($phone));
        if (str_starts_with($p, '+923')) {
            return '03' . substr($p, 4);
        }
        if (str_starts_with($p, '923')) {
            return '03' . substr($p, 3);
        }
        if (str_starts_with($p, '3') && strlen($p) === 10) {
            return '0' . $p;
        }
        return $p;
    }

    /** Has this phone number already placed a (not cancelled) order with any code of the same batch? */
    public static function phoneAlreadyUsed(Coupon $coupon, string $phone): bool
    {
        if ($phone === '') {
            return false;
        }
        return Order::where('phone', $phone)
            ->where('status', '!=', 'cancelled')
            ->whereIn('coupon_code', Coupon::where('coupon_batch_id', $coupon->coupon_batch_id)->select('code'))
            ->exists();
    }

    /** Discount for the code kept in this visitor's session (0 when none or no longer valid). */
    public static function sessionDiscount(float $subtotal): array
    {
        $code = Session::get(self::SESSION_KEY);
        if (!$code) {
            return ['code' => null, 'discount' => 0.0];
        }

        $result = self::check($code, $subtotal);
        if (!$result['ok']) {
            Session::forget(self::SESSION_KEY);
            return ['code' => null, 'discount' => 0.0];
        }

        return ['code' => $result['coupon']->code, 'discount' => $result['discount']];
    }
}
