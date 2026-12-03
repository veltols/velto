<?php

namespace App\Http\Controllers;

use App\Models\ShippingRate;

class PageController extends Controller
{
    public function about()
    {
        return view('pages.about');
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function shipping()
    {
        $rate = ShippingRate::where('is_active', true)->where('is_default', true)->first()
            ?? ShippingRate::where('is_active', true)->first();

        $shippingCost = $rate ? (float) $rate->rate : null;
        $freeFrom = $rate && $rate->min_order_amount !== null && (float) $rate->min_order_amount > 0
            ? (float) $rate->min_order_amount
            : null;

        return view('pages.shipping', compact('shippingCost', 'freeFrom'));
    }

    public function returns()
    {
        return view('pages.returns');
    }

    public function privacy()
    {
        return view('pages.privacy');
    }

    public function terms()
    {
        return view('pages.terms');
    }
}
