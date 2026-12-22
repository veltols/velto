@php($ad = $ad ?? null)
@csrf

<div>
    <label for="name" class="block text-sm font-semibold text-gray-700">Ad name (only you see this) <span class="text-red-500">*</span></label>
    <input type="text" name="name" id="name" value="{{ old('name', $ad->name ?? '') }}" placeholder="e.g. Yolkar.com banner" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <label for="placement" class="block text-sm font-semibold text-gray-700">Where should it show? <span class="text-red-500">*</span></label>
        <select name="placement" id="placement" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
            @foreach(\App\Models\Ad::PLACEMENTS as $key => $text)
                <option value="{{ $key }}" {{ old('placement', $ad->placement ?? 'home') === $key ? 'selected' : '' }}>{{ $text }}</option>
            @endforeach
        </select>
        <p class="text-xs text-gray-500 mt-1">If two ads use the same place, they take turns.</p>
        @error('placement') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="label" class="block text-sm font-semibold text-gray-700">Small label on the ad <span class="text-red-500">*</span></label>
        <select name="label" id="label" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
            @foreach(\App\Models\Ad::LABELS as $l)
                <option value="{{ $l }}" {{ old('label', $ad->label ?? 'Ad') === $l ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        <p class="text-xs text-gray-500 mt-1">Shown in the corner so visitors know it is an ad.</p>
    </div>
</div>

<div>
    <label for="link_url" class="block text-sm font-semibold text-gray-700">Where does the ad go when clicked? <span class="text-red-500">*</span></label>
    <input type="url" name="link_url" id="link_url" value="{{ old('link_url', $ad->link_url ?? '') }}" placeholder="https://yolkar.com" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
    <p class="text-xs text-gray-500 mt-1">It opens in a new tab. The click is counted by us first.</p>
    @error('link_url') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
</div>

<div class="rounded-md border border-gray-200 bg-gray-50 p-4 space-y-5">
    <div>
        <label for="image" class="block text-sm font-semibold text-gray-700">Ad image (computer) @if(!$ad)<span class="text-red-500">*</span>@endif</label>
        @if($ad)
            <img src="{{ $ad->imageUrl() }}" alt="" class="mt-2 rounded border border-gray-200" style="max-width:100%;height:auto;max-height:110px;">
        @endif
        <input type="file" name="image" id="image" accept="image/*" {{ $ad ? '' : 'required' }} class="mt-2 block w-full text-sm text-gray-700">
        <p class="text-xs text-gray-500 mt-1">Best size <strong>1200 x 300 pixels</strong> (4 times wider than tall). JPG or WebP, under 300 KB if possible. Maximum 3 MB.</p>
        @error('image') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="mobile_image" class="block text-sm font-semibold text-gray-700">Ad image for phones (optional)</label>
        @if($ad && $ad->mobile_image_path)
            <img src="{{ $ad->mobileImageUrl() }}" alt="" class="mt-2 rounded border border-gray-200" style="max-width:100%;height:auto;max-height:110px;">
            <label class="mt-2 flex items-center gap-2 text-xs text-gray-700"><input type="checkbox" name="remove_mobile_image" value="1" class="rounded border-gray-300 text-black focus:ring-black"> Remove this phone image</label>
        @endif
        <input type="file" name="mobile_image" id="mobile_image" accept="image/*" class="mt-2 block w-full text-sm text-gray-700">
        <p class="text-xs text-gray-500 mt-1">Best size <strong>800 x 500 pixels</strong>. If you skip it, phones use the computer image.</p>
        @error('mobile_image') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="alt_text" class="block text-sm font-semibold text-gray-700">Short text describing the image (optional)</label>
        <input type="text" name="alt_text" id="alt_text" value="{{ old('alt_text', $ad->alt_text ?? '') }}" maxlength="150" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <label for="starts_at" class="block text-sm font-semibold text-gray-700">Start date (optional)</label>
        <input type="date" name="starts_at" id="starts_at" value="{{ old('starts_at', $ad && $ad->starts_at ? $ad->starts_at->format('Y-m-d') : '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
        @error('starts_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="ends_at" class="block text-sm font-semibold text-gray-700">End date (optional)</label>
        <input type="date" name="ends_at" id="ends_at" value="{{ old('ends_at', $ad && $ad->ends_at ? $ad->ends_at->format('Y-m-d') : '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
        <p class="text-xs text-gray-500 mt-1">The ad stops by itself after this day.</p>
        @error('ends_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
</div>

<label class="flex items-center gap-2 text-sm text-gray-800">
    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $ad ? $ad->is_active : true) ? 'checked' : '' }} class="rounded border-gray-300 text-black focus:ring-black">
    <span><strong>Show this ad on the website</strong></span>
</label>
