<?php

namespace App\Http\Controllers;

use App\Models\Ad;

class AdController extends Controller
{
    /** The ad link points here: it counts the click, then sends the visitor on to the advertiser. */
    public function go(Ad $ad)
    {
        if (!$ad->isLive()) {
            return redirect()->route('home');
        }

        if (!request()->isMethod('HEAD')) {
            $ad->increment('clicks');
        }

        return redirect()->away($ad->link_url)
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
