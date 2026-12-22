<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ShippingRate;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show($slug)
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'images', 'approvedReviews', 'variants' => function ($query) {
                $query->where('is_available', true);
            }])
            ->first();

        if (!$product) {
            // A removed or hidden product keeps its old links: send visitors to its category
            $old = Product::withTrashed()->with('category')->where('slug', $slug)->first();
            if ($old) {
                return $old->category && $old->category->is_active
                    ? redirect()->route('shop.category', $old->category->slug, 301)
                    : redirect()->route('shop.index', [], 301);
            }
            // The product was renamed: the old address starts with the new slug (or the other way round)
            $renamed = Product::where('is_active', true)
                ->where(function ($q) use ($slug) {
                    $q->whereRaw('? LIKE CONCAT(slug, "%")', [$slug])
                      ->orWhere(fn ($q2) => $q2->whereRaw('LENGTH(?) >= 25', [$slug])->whereRaw('slug LIKE CONCAT(?, "%")', [$slug]));
                })
                ->orderByRaw('LENGTH(slug) DESC')
                ->first();
            if ($renamed) {
                return redirect()->route('product.show', $renamed->slug, 301);
            }

            abort(404);
        }

        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->with(['primaryImage', 'images', 'variants'])
            ->take(4)
            ->get();

        $reviews = $product->approvedReviews;
        $averageRating = $product->averageRating();
        $ratingBreakdown = $product->ratingBreakdown();
        $reviewsCount = $reviews->count();

        $shippingRate = ShippingRate::where('is_active', true)->where('is_default', true)->first()
            ?? ShippingRate::where('is_active', true)->first();

        $shippingConfig = [
            'name' => $shippingRate ? $shippingRate->name : 'Standard Delivery',
            'rate' => $shippingRate ? (float)$shippingRate->rate : 200.0,
            'min_order_amount' => $shippingRate && $shippingRate->min_order_amount !== null ? (float)$shippingRate->min_order_amount : null,
            'notes' => $shippingRate ? $shippingRate->notes : 'Delivery within 4-5 business days',
        ];

        return view('products.show', compact('product', 'relatedProducts', 'reviews', 'averageRating', 'ratingBreakdown', 'reviewsCount', 'shippingConfig'));
    }

    public function storeReview(Request $request, Product $product)
    {
        $validated = $request->validate([
            'rating'          => 'required|integer|min:1|max:5',
            'customer_name'   => 'required|string|max:255',
            'customer_email'  => 'nullable|email|max:255',
            'title'           => 'required|string|max:255',
            'description'     => 'required|string|max:3000',
        ]);

        $review = $product->reviews()->create([
            'rating'            => $validated['rating'],
            'customer_name'     => $validated['customer_name'],
            'customer_email'    => $validated['customer_email'] ?? null,
            'title'             => $validated['title'],
            'description'       => $validated['description'],
            'status'            => 'pending', // Pending admin approval before publishing
            'verified_purchase' => false,
            'is_featured'       => false,
        ]);

        $pendingMessage = 'Thank you! Your review has been submitted and is currently pending review. It will be published as soon as our team approves it.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $pendingMessage,
                'review'  => $review,
            ]);
        }

        return back()->with('success', $pendingMessage);
    }

    public function quickView($id)
    {
        $product = Product::with(['category', 'images', 'primaryImage', 'variants' => function ($query) {
            $query->where('is_available', true);
        }])
        ->where('is_active', true)
        ->findOrFail($id);

        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'base_price' => (float)$product->base_price,
                'sale_price' => $product->sale_price ? (float)$product->sale_price : null,
                'allow_preorder' => $product->allowsPreorder(),
                'is_on_sale' => $product->isOnSale(),
                'discount_percent' => $product->discountPercentage(),
                'show_url' => route('product.show', $product->slug),
                'images' => $product->images->map(function ($img) {
                    return [
                        'id' => $img->id,
                        'url' => str_starts_with($img->image_path, 'http') ? $img->image_path : asset('storage/' . $img->image_path),
                        'color' => $img->color ? trim($img->color) : null,
                        'is_primary' => (bool)$img->is_primary,
                    ];
                }),
                'variants' => $product->variants->reject(fn ($v) => is_numeric($v->size) && (int) $v->size <= 39)->values()->map(function ($v) {
                    return [
                        'id' => $v->id,
                        'size' => $v->size,
                        'color' => $v->color,
                        'stock_quantity' => (int)$v->stock_quantity,
                        'price' => (float)$v->price,
                        'sale_price' => $v->sale_price ? (float)$v->sale_price : null,
                    ];
                }),
            ]
        ]);
    }
}
