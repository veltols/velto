@extends('layouts.admin')

@section('header', 'New Code Batch')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center space-x-2 text-sm text-gray-500">
            <a href="{{ route('admin.coupons.index') }}" class="hover:text-black">Promo Codes</a>
            <span>/</span>
            <span class="text-gray-900 font-medium">New batch</span>
        </div>

        <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-900">Create a batch of promo codes</h3>
                <p class="text-sm text-gray-500 mt-1">Choose below how many times each code can be used. Download the list afterwards and give it to your partner.</p>
            </div>

            <form action="{{ route('admin.coupons.store') }}" method="POST" class="p-6 space-y-6" x-data="{ type: '{{ old('discount_type', 'percent') }}', uses: '{{ old('uses_mode', 'once') }}' }">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-semibold text-gray-700">Batch name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="e.g. Yolkar partner - January" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="rounded-md border border-gray-200 bg-gray-50 p-4 space-y-5">
                <p class="text-sm font-semibold text-gray-900">Codes</p>
                <div>
                    <label for="manual_codes" class="block text-sm font-semibold text-gray-700">Option A: type your own codes</label>
                    <textarea name="manual_codes" id="manual_codes" rows="5" placeholder="YOLKAR-ALI01&#10;YOLKAR-SARA02&#10;WELCOME500" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm font-mono uppercase placeholder:normal-case">{{ old('manual_codes') }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">One code per line (or separated by commas). If you fill this box, the codes below are ignored. You can paste a list from Excel too.</p>
                    @error('manual_codes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">or</p>
                <p class="text-sm font-semibold text-gray-700 -mb-3">Option B: let the system make random codes</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="prefix" class="block text-sm font-semibold text-gray-700">Code prefix (partner name)</label>
                        <input type="text" name="prefix" id="prefix" value="{{ old('prefix') }}" placeholder="YOLKAR" maxlength="15" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm uppercase">
                        <p class="text-xs text-gray-500 mt-1">Codes will look like PREFIX-X7K2P9.</p>
                        @error('prefix') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="count" class="block text-sm font-semibold text-gray-700">How many codes?</label>
                        <input type="number" name="count" id="count" value="{{ old('count', 100) }}" min="1" max="5000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        <p class="text-xs text-gray-500 mt-1">Up to 5000 at a time.</p>
                        @error('count') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="discount_type" class="block text-sm font-semibold text-gray-700">Discount type <span class="text-red-500">*</span></label>
                        <select name="discount_type" id="discount_type" x-model="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                            <option value="percent">Percent (e.g. 10% off)</option>
                            <option value="fixed">Fixed amount (e.g. Rs. 500 off)</option>
                        </select>
                    </div>
                    <div>
                        <label for="discount_value" class="block text-sm font-semibold text-gray-700">
                            <span x-text="type === 'percent' ? 'Percent off' : 'Rupees off'"></span> <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" min="1" name="discount_value" id="discount_value" value="{{ old('discount_value') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        @error('discount_value') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div x-show="type === 'percent'">
                        <label for="max_discount" class="block text-sm font-semibold text-gray-700">Maximum discount in Rs. (optional)</label>
                        <input type="number" min="1" name="max_discount" id="max_discount" value="{{ old('max_discount') }}" placeholder="e.g. 2000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        <p class="text-xs text-gray-500 mt-1">Stops a big order from getting a very large discount.</p>
                        @error('max_discount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="min_order" class="block text-sm font-semibold text-gray-700">Minimum order in Rs. (optional)</label>
                        <input type="number" min="0" name="min_order" id="min_order" value="{{ old('min_order') }}" placeholder="e.g. 8000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        @error('min_order') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="uses_mode" class="block text-sm font-semibold text-gray-700">How many times can each code be used? <span class="text-red-500">*</span></label>
                        <select name="uses_mode" id="uses_mode" x-model="uses" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                            <option value="once">Once (one order per code)</option>
                            <option value="limited">A fixed number of times</option>
                            <option value="unlimited">Unlimited (any number of orders)</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Use "Once" for personal codes. Use "Unlimited" for a public code like WELCOME500.</p>
                    </div>
                    <div x-show="uses === 'limited'">
                        <label for="uses_per_code" class="block text-sm font-semibold text-gray-700">Number of uses per code</label>
                        <input type="number" min="2" name="uses_per_code" id="uses_per_code" value="{{ old('uses_per_code') }}" placeholder="e.g. 50" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        @error('uses_per_code') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div x-show="uses !== 'once'">
                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="once_per_customer" value="1" {{ old('once_per_customer') ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-black focus:ring-black">
                        <span><strong>Each customer can use it only once.</strong> The customer's phone number is checked, so the same number cannot use this batch again.</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="expires_at" class="block text-sm font-semibold text-gray-700">Valid until (optional)</label>
                        <input type="date" name="expires_at" id="expires_at" value="{{ old('expires_at') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        <p class="text-xs text-gray-500 mt-1">Leave empty for no expiry. The code works up to the end of this day.</p>
                        @error('expires_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="notes" class="block text-sm font-semibold text-gray-700">Note (optional)</label>
                        <input type="text" name="notes" id="notes" value="{{ old('notes') }}" maxlength="255" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ route('admin.coupons.index') }}" class="text-sm font-medium text-gray-600 hover:text-black">Cancel</a>
                    <button type="submit" class="rounded-md bg-black px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-gray-800">Create codes</button>
                </div>
            </form>
        </div>
    </div>
@endsection
