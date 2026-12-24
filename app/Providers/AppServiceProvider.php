<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useTailwind();

        view()->composer('layouts.app', function ($view) {
            $view->with('categories', \App\Models\Category::where('is_active', true)->orderBy('display_order')->get());

            // Sale mega menu: cached for a few minutes so the header stays fast
            $view->with('saleMenu', \Illuminate\Support\Facades\Cache::remember('sale_menu_v1', 300, function () {
                try {
                    $onSale = \App\Models\Product::where('is_active', true)
                        ->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'base_price');

                    $rows = (clone $onSale)->with('primaryImage')->get();
                    if ($rows->isEmpty()) {
                        return null;
                    }
                    $pct = fn ($p) => (int) round(($p->base_price - $p->sale_price) / $p->base_price * 100);

                    $cats = \App\Models\Category::where('is_active', true)->orderBy('display_order')->get()
                        ->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug, 'count' => $rows->where('category_id', $c->id)->count()])
                        ->filter(fn ($c) => $c['count'] > 0)->values()->all();

                    $featured = $rows->sortByDesc($pct)->take(3)->map(fn ($p) => [
                        'name' => $p->name, 'slug' => $p->slug, 'pct' => $pct($p),
                        'price' => $p->sale_price, 'was' => $p->base_price,
                        'image' => $p->primaryImage && $p->primaryImage->image_path ? \App\Helpers\ImageHelper::thumb($p->primaryImage->image_path, 480) : null,
                    ])->values()->all();

                    return ['count' => $rows->count(), 'max_pct' => $rows->map($pct)->max(), 'categories' => $cats, 'featured' => $featured];
                } catch (\Throwable $e) {
                    return null;
                }
            }));

            // Cart Data
            $sessionId = \Illuminate\Support\Facades\Session::get('cart_session_id');
            $userId = auth()->id();
            $cartCount = 0;
            $cartTotal = 0;

            if ($sessionId || $userId) {
                $cartItems = \App\Models\Cart::where(function($q) use ($sessionId, $userId) {
                    if ($sessionId) $q->where('session_id', $sessionId);
                    if ($userId) $q->orWhere('user_id', $userId);
                })->get();

                $cartCount = $cartItems->sum('quantity');
                $cartTotal = $cartItems->sum(function($item) {
                    $price = $item->variant ? $item->variant->final_price : $item->product->price;
                    return $price * $item->quantity;
                });
            }
            
            $view->with('cartCount', $cartCount);
            $view->with('cartTotal', $cartTotal);

            $defaultShippingRate = \App\Models\ShippingRate::where('is_active', true)->where('is_default', true)->first()
                ?? \App\Models\ShippingRate::where('is_active', true)->first();

            // Dynamic free shipping text calculation
            $freeShippingThreshold = null;
            if ($defaultShippingRate && $defaultShippingRate->min_order_amount && (float)$defaultShippingRate->min_order_amount > 0) {
                $freeShippingThreshold = (float)$defaultShippingRate->min_order_amount;
            } else {
                $rateWithMin = \App\Models\ShippingRate::where('is_active', true)
                    ->whereNotNull('min_order_amount')
                    ->where('min_order_amount', '>', 0)
                    ->orderBy('min_order_amount')
                    ->first();
                if ($rateWithMin) {
                    $freeShippingThreshold = (float)$rateWithMin->min_order_amount;
                }
            }

            $freeShippingText = null;
            if ($defaultShippingRate && (float)$defaultShippingRate->rate <= 0) {
                $freeShippingText = 'FREE SHIPPING ON ALL ORDERS';
            } elseif ($freeShippingThreshold !== null && $freeShippingThreshold > 0) {
                $formattedAmount = ($freeShippingThreshold >= 1000 && ((int)$freeShippingThreshold % 1000 === 0))
                    ? ((int)($freeShippingThreshold / 1000) . 'k PKR')
                    : (number_format($freeShippingThreshold) . ' PKR');
                $freeShippingText = 'free shipping above ' . $formattedAmount;
            }

            $view->with('defaultShippingRate', $defaultShippingRate);
            $view->with('freeShippingText', $freeShippingText);
        });
    }
}
