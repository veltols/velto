<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\ShippingRateController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\AdController as AdminAdController;
use App\Http\Controllers\AdController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/storage/thumbs/{width}/{path}', [\App\Http\Controllers\ThumbnailController::class, 'show'])->where(['width' => '[0-9]+', 'path' => '[A-Za-z0-9_\-]+/[A-Za-z0-9_\-]+\.webp'])->name('thumb');
Route::get('/about-us', [PageController::class, 'about'])->name('pages.about');
Route::get('/contact-us', [PageController::class, 'contact'])->name('pages.contact');
Route::get('/shipping-policy', [PageController::class, 'shipping'])->name('pages.shipping');
Route::get('/return-policy', [PageController::class, 'returns'])->name('pages.returns');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('pages.terms');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{category}', [ShopController::class, 'category'])->name('shop.category');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/product/{product}/reviews', [ProductController::class, 'storeReview'])->name('product.reviews.store');
Route::get('/products/{id}/quick-view', [ProductController::class, 'quickView'])->name('product.quick-view');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::put('/cart/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/ad/{ad}/go', [AdController::class, 'go'])->middleware('throttle:60,1')->name('ad.go');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::post('/checkout/shipping-rate', [CheckoutController::class, 'getShippingRate'])->name('checkout.shipping-rate');
Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:15,1')->name('checkout.coupon.apply');
Route::delete('/checkout/coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
// Email previews show real customer data, so admins only
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/preview/order-email/{id?}', function ($id = null) {
        $order = $id ? \App\Models\Order::with(['items.product.primaryImage', 'items.product.images'])->find($id) 
                     : \App\Models\Order::with(['items.product.primaryImage', 'items.product.images'])->latest()->first();
        if (!$order) {
            return 'No orders found in database to preview email with.';
        }
        return new \App\Mail\OrderConfirmationMail($order);
    })->name('email.preview');

    Route::get('/preview/admin-order-email/{id?}', function ($id = null) {
        $order = $id ? \App\Models\Order::with(['items.product.primaryImage', 'items.product.images'])->find($id) 
                     : \App\Models\Order::with(['items.product.primaryImage', 'items.product.images'])->latest()->first();
        if (!$order) {
            return 'No orders found in database to preview email with.';
        }
        return new \App\Mail\AdminNewOrderMail($order);
    })->name('email.admin.preview');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        Route::resource('categories', CategoryController::class);
        Route::resource('products', AdminProductController::class);
        Route::resource('orders', OrderController::class);
        Route::resource('customers', CustomerController::class);
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::resource('banners', BannerController::class);
        Route::resource('reviews', AdminReviewController::class);
        Route::patch('reviews/{review}/toggle-status', [AdminReviewController::class, 'toggleStatus'])->name('reviews.toggle-status');
        Route::resource('ads', AdminAdController::class)->except(['show']);
        Route::patch('ads/{ad}/toggle', [AdminAdController::class, 'toggle'])->name('ads.toggle');
        Route::get('coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::get('coupons/create', [CouponController::class, 'create'])->name('coupons.create');
        Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::get('coupons/{batch}', [CouponController::class, 'show'])->name('coupons.show');
        Route::get('coupons/{batch}/download', [CouponController::class, 'download'])->name('coupons.download');
        Route::get('coupons/{batch}/edit', [CouponController::class, 'edit'])->name('coupons.edit');
        Route::put('coupons/{batch}', [CouponController::class, 'update'])->name('coupons.update');
        Route::post('coupons/{batch}/codes', [CouponController::class, 'addCodes'])->name('coupons.add-codes');
        Route::patch('coupons/{batch}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
        Route::delete('coupons/{batch}', [CouponController::class, 'destroy'])->name('coupons.destroy');
        Route::resource('shipping-rates', ShippingRateController::class);
        Route::patch('shipping-rates/{shipping_rate}/toggle-status', [ShippingRateController::class, 'toggleStatus'])->name('shipping-rates.toggle-status');
        Route::post('shipping-rates/{shipping_rate}/set-default', [ShippingRateController::class, 'setDefault'])->name('shipping-rates.set-default');
        
        // Product Images
        Route::delete('/products/{product}/images/{image}', [AdminProductController::class, 'destroyImage'])->name('products.images.destroy');
        Route::post('/products/{product}/images/{image}/primary', [AdminProductController::class, 'setPrimaryImage'])->name('products.images.primary');
        Route::post('/products/{product}/images/{image}/color', [AdminProductController::class, 'updateImageColor'])->name('products.images.color');
        Route::get('/profile', [App\Http\Controllers\Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [App\Http\Controllers\Admin\ProfileController::class, 'update'])->name('profile.update');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // User Account Routes
    Route::get('/account', [App\Http\Controllers\AccountController::class, 'index'])->name('account.index');
    Route::get('/account/orders', [App\Http\Controllers\AccountController::class, 'orders'])->name('account.orders');
    Route::get('/account/orders/{order}', [App\Http\Controllers\AccountController::class, 'showOrder'])->name('account.orders.show');
});

require __DIR__.'/auth.php';







Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
