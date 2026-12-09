<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Banner;
use App\Models\Review;

class HomeController extends Controller
{
    public function index()
    {
        $featured = Product::with('primaryImage', 'images', 'category', 'variants')
            ->where('is_featured', true)
            ->where('is_active', true)
            ->latest()
            ->take(8)
            ->get();

        $newArrivals = Product::with('primaryImage', 'images', 'category', 'variants')
            ->where('is_active', true)
            ->latest()
            ->take(8)
            ->get();

        $categories = Category::with(['products.primaryImage'])->withCount(['products' => fn ($query) => $query->where('is_active', true)])->where('is_active', true)->orderBy('display_order')->get();

        // Shoes shown on the hanging rail: each tab is one set of up to 6 products
        $rail = fn () => Product::with('primaryImage', 'images')->where('is_active', true);
        $byCategory = fn (string $slug) => $rail()->whereHas('category', fn ($q) => $q->where('slug', $slug))->latest()->take(6)->get();
        $railSets = [
            'picks' => ['label' => 'Our Picks', 'products' => $rail()->where('is_featured', true)->latest('updated_at')->take(6)->get()],
            'loafers' => ['label' => 'Leather Loafers', 'products' => $byCategory('mens-leather-loafers')],
            'formal' => ['label' => 'Formal Shoes', 'products' => $byCategory('mens-formal-shoes')],
            'winter' => ['label' => 'Winter Boots', 'products' => $byCategory('mens-chelsea-boots')],
        ];
        // A tab needs at least two pairs to look right on the rail
        $railSets = array_filter($railSets, fn ($set) => $set['products']->count() >= 2);

        // Hero slider banners (multiple, ordered)
        $sliderBanners = Banner::where('is_active', true)->where('is_slider', true)->orderBy('sort_order')->get();

        // Mid-page single banner
        $banner = Banner::where('is_active', true)->where('is_slider', false)->first();

        // Approved reviews (featured first, then 5 stars)
        $reviews = Review::with('product.primaryImage')
            ->approved()
            ->orderByRaw('is_featured DESC, rating DESC, created_at DESC')
            ->take(6)
            ->get();

        return view('home', compact('featured', 'newArrivals', 'categories', 'banner', 'sliderBanners', 'reviews', 'railSets'));
    }
}
