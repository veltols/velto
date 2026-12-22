<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdController extends Controller
{
    public function index()
    {
        $ads = Ad::latest()->get();

        return view('admin.ads.index', compact('ads'));
    }

    public function create()
    {
        return view('admin.ads.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);

        $data['image_path'] = $request->file('image')->store('ads', 'public');
        if ($request->hasFile('mobile_image')) {
            $data['mobile_image_path'] = $request->file('mobile_image')->store('ads', 'public');
        }
        $data['is_active'] = $request->boolean('is_active');

        Ad::create($data);

        return redirect()->route('admin.ads.index')->with('success', 'Ad created.');
    }

    public function edit(Ad $ad)
    {
        return view('admin.ads.edit', compact('ad'));
    }

    public function update(Request $request, Ad $ad)
    {
        $data = $this->validated($request, false);

        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($ad->image_path);
            $data['image_path'] = $request->file('image')->store('ads', 'public');
        }
        if ($request->boolean('remove_mobile_image') && $ad->mobile_image_path) {
            Storage::disk('public')->delete($ad->mobile_image_path);
            $data['mobile_image_path'] = null;
        }
        if ($request->hasFile('mobile_image')) {
            if ($ad->mobile_image_path) {
                Storage::disk('public')->delete($ad->mobile_image_path);
            }
            $data['mobile_image_path'] = $request->file('mobile_image')->store('ads', 'public');
        }
        $data['is_active'] = $request->boolean('is_active');

        $ad->update($data);

        return redirect()->route('admin.ads.index')->with('success', 'Ad updated.');
    }

    public function toggle(Ad $ad)
    {
        $ad->update(['is_active' => !$ad->is_active]);

        return back()->with('success', 'Ad ' . ($ad->is_active ? 'resumed' : 'paused') . '.');
    }

    public function destroy(Ad $ad)
    {
        Storage::disk('public')->delete(array_filter([$ad->image_path, $ad->mobile_image_path]));
        $ad->delete();

        return redirect()->route('admin.ads.index')->with('success', 'Ad deleted.');
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'placement' => ['required', Rule::in(array_keys(Ad::PLACEMENTS))],
            'image' => ($creating ? 'required' : 'nullable') . '|image|mimes:jpeg,png,jpg,webp,gif|max:3072',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:3072',
            'link_url' => ['required', 'url', 'max:500', 'regex:/^https?:\/\//i'],
            'label' => ['required', Rule::in(Ad::LABELS)],
            'alt_text' => 'nullable|string|max:150',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ], [
            'link_url.regex' => 'The link must start with http:// or https://',
            'image.max' => 'The image is bigger than 3 MB. Please make it smaller (a JPG or WebP of about 200 KB is best).',
        ]);
    }
}
