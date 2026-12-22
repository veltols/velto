<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Coupon;
use App\Services\CouponService;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\OrderItem;
use App\Models\ShippingRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CheckoutController extends Controller
{
    private function getSessionId()
    {
         if (!Session::has('cart_session_id')) {
            Session::put('cart_session_id', Str::uuid()->toString());
        }
        return Session::get('cart_session_id');
    }

    public function index()
    {
        $userId = auth()->id();
        $sessionId = $this->getSessionId();

        $cartItems = Cart::with(['product', 'variant'])
            ->where(function ($query) use ($sessionId, $userId) {
                $query->where('session_id', $sessionId);
                if ($userId) {
                     $query->orWhere('user_id', $userId);
                }
            })
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index');
        }

        if ($soldOut = $this->soldOutItem($cartItems)) {
            return redirect()->route('cart.index')->with('error', $soldOut . ' is sold out. Please remove it from your cart to continue.');
        }

        $subtotal = $cartItems->sum(function ($item) {
            $price = $item->variant ? $item->variant->final_price : $item->product->price;
            return $price * $item->quantity;
        });
        
        $userCity = auth()->user() ? auth()->user()->city : null;
        $shippingData = ShippingRate::resolveRate($userCity, (float)$subtotal);
        $shipping = (float)$shippingData['cost'];
        $applied = CouponService::sessionDiscount((float)$subtotal);
        $couponCode = $applied['code'];
        $discount = $applied['discount'];
        $total = $subtotal - $discount + $shipping;

        return view('checkout.index', compact('cartItems', 'subtotal', 'shipping', 'total', 'shippingData', 'couponCode', 'discount'));
    }

    public function store(Request $request)
    {
        // Pre-sanitize phone input (remove spaces, dashes, parentheses) so formatted inputs like "303 1234567" or " 3031234567 " never fail
        if ($request->has('phone')) {
            $rawPhone = (string) $request->input('phone');
            $sanitizedPhone = preg_replace('/[^\d+]/', '', trim($rawPhone));
            $request->merge(['phone' => $sanitizedPhone]);
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'regex:/^(03\d{9}|3\d{9}|923\d{9}|\+923\d{9}|\+[1-9]\d{9,14})$/',
            ],
            'email' => 'nullable|email|max:255',
            'country' => 'sometimes|nullable|string|max:100',
            'shipping_address' => 'required|string',
            'city' => 'required|string|max:100',
            'postal_code' => 'sometimes|nullable|string|max:20',
        ], [
            'phone.required' => 'Phone number is required.',
            'phone.regex' => 'Please enter a complete 11-digit mobile number (e.g. 0300 1234567 or 300 1234567).',
        ]);

        // Standardize Pakistani numbers to 03XXXXXXXXX (11 digits)
        $cleanPhone = preg_replace('/[^\d+]/', '', $validated['phone']);
        if (str_starts_with($cleanPhone, '+923')) {
            $cleanPhone = '03' . substr($cleanPhone, 4);
        } elseif (str_starts_with($cleanPhone, '923')) {
            $cleanPhone = '03' . substr($cleanPhone, 3);
        } elseif (str_starts_with($cleanPhone, '3') && strlen($cleanPhone) === 10) {
            $cleanPhone = '0' . $cleanPhone;
        }
        $validated['phone'] = $cleanPhone;

        // Determine user (Guest or Auth)
        $user = auth()->user();
        
        // Without an email there is no account: the order is placed as a guest
        $email = $validated['email'] ?? null;
        if (!$user && $email) {
            $user = User::where('email', $email)->first();

            // An existing account is never logged in from checkout: knowing an email
            // is not proof of ownership. The order is only linked to that account.
            if (!$user) {
                // Auto-register new user
                $password = Str::random(10);
                $user = User::create([
                    'name' => $validated['customer_name'],
                    'email' => $email,
                    'password' => Hash::make($password),
                    'phone' => $validated['phone'],
                    'address' => $validated['shipping_address'],
                    'city' => $validated['city'],
                    'postal_code' => $validated['postal_code'] ?? null,
                ]);
                // TODO: Send email with password

                // Log in only the account that was just created
                auth()->login($user);
            }
        }

        $userId = $user?->id;
        $sessionId = $this->getSessionId();

        // A guest only owns the cart of this session
        $authId = auth()->id();
        $cartItems = Cart::with(['product', 'variant'])
            ->where(function ($query) use ($sessionId, $authId) {
                $query->where('session_id', $sessionId);
                if ($authId) {
                    $query->orWhere('user_id', $authId);
                }
            })
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Cart is empty');
        }

        if ($soldOut = $this->soldOutItem($cartItems)) {
            return redirect()->route('cart.index')->with('error', $soldOut . ' is sold out. Please remove it from your cart to continue.');
        }

        $subtotal = $cartItems->sum(function ($item) {
            $price = $item->variant ? $item->variant->final_price : $item->product->price;
            return $price * $item->quantity;
        });

        // Determine shipping cost dynamically based on city and subtotal from configured Shipping Rates
        $resolvedShipping = ShippingRate::resolveRate($validated['city'], (float)$subtotal);
        $shippingCost = (float)$resolvedShipping['cost']; 

        $applied = CouponService::sessionDiscount((float)$subtotal);
        $couponCode = $applied['code'];
        $discount = $applied['discount'];

        // "Once per customer" codes: the phone number is only known now, so it is checked here
        if ($couponCode) {
            $phoneCheck = CouponService::check($couponCode, (float)$subtotal, $validated['phone']);
            if (!$phoneCheck['ok']) {
                Session::forget(CouponService::SESSION_KEY);
                return redirect()->route('checkout.index')->withInput()->with('error', $phoneCheck['message'] . ' The code was removed from your order. Please check the total and place the order again.');
            }
        }
        
        try {
            DB::beginTransaction();

            // Take the promo code for this order. The single UPDATE only succeeds for one buyer,
            // so a code can never be used twice, even by two people at the same moment.
            $coupon = null;
            if ($couponCode) {
                $coupon = Coupon::where('code', $couponCode)->lockForUpdate()->first();
                if ($coupon) {
                    $coupon->load('batch');
                }
                if (!$coupon || $coupon->isExhausted()) {
                    DB::rollBack();
                    Session::forget(CouponService::SESSION_KEY);
                    return redirect()->route('checkout.index')->with('error', 'Your promo code is no longer available. Please check the total and place the order again.');
                }
            }

            $order = Order::create([
                'user_id' => $userId,
                'order_number' => 'ORD-' . strtoupper(Str::random(10)),
                'customer_name' => $validated['customer_name'],
                'email' => $validated['email'] ?? '',
                'phone' => $validated['phone'],
                'shipping_address' => $validated['shipping_address'],
                'city' => $validated['city'],
                'postal_code' => $validated['postal_code'] ?? null,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'coupon_code' => $couponCode,
                'discount_amount' => $discount,
                'total' => $subtotal - $discount + $shippingCost,
                'status' => 'pending',
                'payment_method' => 'cod',
                'payment_status' => 'pending',
            ]);

            if ($coupon) {
                $coupon->update(['uses_count' => $coupon->uses_count + 1, 'used_at' => now(), 'order_id' => $order->id]);
                Session::forget(CouponService::SESSION_KEY);
            }

            foreach ($cartItems as $item) {
                // Last pair taken by someone else a moment ago? Look at the live stock, locked.
                if ($item->variant && !$item->product->allowsPreorder()) {
                    $live = ProductVariant::whereKey($item->product_variant_id)->lockForUpdate()->first();
                    if (!$live || (int) $live->stock_quantity < $item->quantity) {
                        DB::rollBack();
                        return redirect()->route('cart.index')->with('error', $item->product->name . ' (size ' . $item->variant->size . ') just sold out. Please update your cart.');
                    }
                }

                $price = $item->variant ? $item->variant->final_price : $item->product->price;
                
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_name' => $item->product->name,
                    'variant_info' => $item->variant ? ($item->variant->size . ' / ' . $item->variant->color) : null,
                    'quantity' => $item->quantity,
                    'price' => $price,
                    'subtotal' => $price * $item->quantity,
                ]);

                // Reduce Stock
                if ($item->variant) {
                    $item->variant->decrement('stock_quantity', $item->quantity);
                }
            }

            // Clear Cart
            Cart::whereIn('id', $cartItems->pluck('id'))->delete();

            DB::commit();

            try {
                // Send WhatsApp notification to admin
                app(\App\Services\WhatsAppService::class)->sendOrderNotification($order);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('WhatsApp notification failed: ' . $e->getMessage());
            }

            try {
                // 1. Send Order Confirmation Email to customer
                if (!empty($order->email)) {
                    $order->load(['items.product.primaryImage', 'items.product.images']);
                    \Illuminate\Support\Facades\Mail::to($order->email)->send(new \App\Mail\OrderConfirmationMail($order));
                }

                // 2. Send New Order Alert Email to store admin
                $adminEmail = env('ADMIN_EMAIL', 'veltoleathershoes@gmail.com');
                if (!empty($adminEmail)) {
                    \Illuminate\Support\Facades\Mail::to($adminEmail)->send(new \App\Mail\AdminNewOrderMail($order));
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Order email sending failed: ' . $e->getMessage());
            }

            // Lets a guest see the success page of the order placed in this session
            Session::push('placed_order_ids', $order->id);

            // Redirect to success page with order details
             return redirect()->route('checkout.success', $order->id);

        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Order placement failed: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to place order. Please try again.');
        }
    }

    public function success(Order $order)
    {
        // Ensure the order belongs to this user or was placed in this session
        $isOwner = auth()->check() && $order->user_id === auth()->id();
        if (!$isOwner && !in_array($order->id, Session::get('placed_order_ids', []))) {
            abort(403);
        }

        $order->load('items');

        return view('checkout.success', compact('order'));
    }

    /** Name of the first cart item that can no longer be bought (product without pre-order and no stock). */
    private function soldOutItem($cartItems): ?string
    {
        foreach ($cartItems as $item) {
            if ($item->variant && !$item->product->allowsPreorder() && (int) $item->variant->stock_quantity < $item->quantity) {
                return $item->product->name . ' (size ' . $item->variant->size . ')';
            }
        }
        return null;
    }

    private function cartSubtotal(): float
    {
        $userId = auth()->id();
        $sessionId = $this->getSessionId();

        $items = Cart::with(['product', 'variant'])
            ->where(function ($query) use ($sessionId, $userId) {
                $query->where('session_id', $sessionId);
                if ($userId) {
                    $query->orWhere('user_id', $userId);
                }
            })
            ->get();

        return (float) $items->sum(function ($item) {
            $price = $item->variant ? $item->variant->final_price : $item->product->price;
            return $price * $item->quantity;
        });
    }

    /** Apply a promo code to this visitor's checkout (AJAX). */
    public function applyCoupon(Request $request)
    {
        $request->validate(['code' => 'required|string|max:50']);

        $subtotal = $this->cartSubtotal();
        $result = CouponService::check($request->input('code'), $subtotal, $request->input('phone'));

        if (!$result['ok']) {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }

        Session::put(CouponService::SESSION_KEY, $result['coupon']->code);

        return response()->json(['success' => true, 'message' => $result['message']] + $this->couponTotals($subtotal, $request->input('city')));
    }

    public function removeCoupon(Request $request)
    {
        Session::forget(CouponService::SESSION_KEY);

        return response()->json(['success' => true] + $this->couponTotals($this->cartSubtotal(), $request->input('city')));
    }

    private function couponTotals(float $subtotal, ?string $city): array
    {
        $shippingData = ShippingRate::resolveRate($city ?: (auth()->user()->city ?? null), $subtotal);
        $shipping = (float) $shippingData['cost'];
        $applied = CouponService::sessionDiscount($subtotal);
        $total = $subtotal - $applied['discount'] + $shipping;

        return [
            'code' => $applied['code'],
            'discount' => $applied['discount'],
            'formatted_discount' => 'Rs. ' . number_format($applied['discount']),
            'formatted_cost' => $shipping <= 0 ? 'FREE' : 'Rs. ' . number_format($shipping),
            'formatted_total' => 'Rs. ' . number_format($total),
        ];
    }

    /**
     * Get dynamic shipping rate via AJAX based on city and subtotal.
     */
    public function getShippingRate(Request $request)
    {
        $city = $request->input('city');
        $subtotal = (float) $request->input('subtotal', 0);

        $resolved = ShippingRate::resolveRate($city, $subtotal);
        $cost = (float) $resolved['cost'];
        $discount = CouponService::sessionDiscount($subtotal)['discount'];
        $total = $subtotal - $discount + $cost;

        return response()->json([
            'success' => true,
            'cost' => $cost,
            'formatted_cost' => $cost <= 0 ? 'FREE' : 'Rs. ' . number_format($cost),
            'name' => $resolved['name'],
            'notes' => $resolved['notes'],
            'total' => $total,
            'formatted_total' => 'Rs. ' . number_format($total),
        ]);
    }
}
