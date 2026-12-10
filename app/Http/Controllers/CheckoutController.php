<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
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

        $subtotal = $cartItems->sum(function ($item) {
            $price = $item->variant ? $item->variant->final_price : $item->product->price;
            return $price * $item->quantity;
        });
        
        $userCity = auth()->user() ? auth()->user()->city : null;
        $shippingData = ShippingRate::resolveRate($userCity, (float)$subtotal);
        $shipping = (float)$shippingData['cost'];
        $total = $subtotal + $shipping;

        return view('checkout.index', compact('cartItems', 'subtotal', 'shipping', 'total', 'shippingData'));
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

        $subtotal = $cartItems->sum(function ($item) {
            $price = $item->variant ? $item->variant->final_price : $item->product->price;
            return $price * $item->quantity;
        });

        // Determine shipping cost dynamically based on city and subtotal from configured Shipping Rates
        $resolvedShipping = ShippingRate::resolveRate($validated['city'], (float)$subtotal);
        $shippingCost = (float)$resolvedShipping['cost']; 
        
        try {
            DB::beginTransaction();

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
                'total' => $subtotal + $shippingCost,
                'status' => 'pending',
                'payment_method' => 'cod',
                'payment_status' => 'pending',
            ]);

            foreach ($cartItems as $item) {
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

    /**
     * Get dynamic shipping rate via AJAX based on city and subtotal.
     */
    public function getShippingRate(Request $request)
    {
        $city = $request->input('city');
        $subtotal = (float) $request->input('subtotal', 0);

        $resolved = ShippingRate::resolveRate($city, $subtotal);
        $cost = (float) $resolved['cost'];
        $total = $subtotal + $cost;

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
