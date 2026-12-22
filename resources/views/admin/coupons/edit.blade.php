@extends('layouts.admin')

@section('header', 'Edit Batch')

@php
    $usesMode = old('uses_mode', $batch->uses_per_code === null ? 'unlimited' : ($batch->uses_per_code === 1 ? 'once' : 'limited'));
    $usesValue = old('uses_per_code', $batch->uses_per_code > 1 ? $batch->uses_per_code : '');
@endphp

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center space-x-2 text-sm text-gray-500">
            <a href="{{ route('admin.coupons.index') }}" class="hover:text-black">Promo Codes</a>
            <span>/</span>
            <a href="{{ route('admin.coupons.show', $batch) }}" class="hover:text-black">{{ $batch->name }}</a>
            <span>/</span>
            <span class="text-gray-900 font-medium">Edit</span>
        </div>

        <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-900">Edit discount and rules</h3>
                <p class="text-sm text-gray-500 mt-1">The change applies to <strong>all codes of this batch</strong>, also the ones you already gave out. Orders that are already placed do not change.</p>
            </div>

            <form action="{{ route('admin.coupons.update', $batch) }}" method="POST" class="p-6 space-y-6" x-data="{ type: '{{ old('discount_type', $batch->discount_type) }}', uses: '{{ $usesMode }}' }">
                @csrf @method('PUT')

                <div>
                    <label for="name" class="block text-sm font-semibold text-gray-700">Batch name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" id="name" value="{{ old('name', $batch->name) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="discount_type" class="block text-sm font-semibold text-gray-700">Discount type <span class="text-red-500">*</span></label>
                        <select name="discount_type" id="discount_type" x-model="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                            <option value="percent">Percent (e.g. 15% off)</option>
                            <option value="fixed">Fixed amount (e.g. Rs. 500 off)</option>
                        </select>
                    </div>
                    <div>
                        <label for="discount_value" class="block text-sm font-semibold text-gray-700">
                            <span x-text="type === 'percent' ? 'Percent off' : 'Rupees off'"></span> <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" min="1" name="discount_value" id="discount_value" value="{{ old('discount_value', (float) $batch->discount_value) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        @error('discount_value') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div x-show="type === 'percent'">
                        <label for="max_discount" class="block text-sm font-semibold text-gray-700">Maximum discount in Rs. (optional)</label>
                        <input type="number" min="1" name="max_discount" id="max_discount" value="{{ old('max_discount', $batch->max_discount ? (int) $batch->max_discount : '') }}" placeholder="e.g. 2000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        <p class="text-xs text-gray-500 mt-1">Leave empty for no limit.</p>
                        @error('max_discount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="min_order" class="block text-sm font-semibold text-gray-700">Minimum order in Rs. (optional)</label>
                        <input type="number" min="0" name="min_order" id="min_order" value="{{ old('min_order', $batch->min_order ? (int) $batch->min_order : '') }}" placeholder="e.g. 8000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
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
                    </div>
                    <div x-show="uses === 'limited'">
                        <label for="uses_per_code" class="block text-sm font-semibold text-gray-700">Number of uses per code</label>
                        <input type="number" min="2" name="uses_per_code" id="uses_per_code" value="{{ $usesValue }}" placeholder="e.g. 50" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        @error('uses_per_code') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div x-show="uses !== 'once'">
                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="once_per_customer" value="1" {{ old('once_per_customer', $batch->once_per_customer) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-black focus:ring-black">
                        <span><strong>Each customer can use it only once.</strong> The customer's phone number is checked.</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="expires_at" class="block text-sm font-semibold text-gray-700">Valid until (optional)</label>
                        <input type="date" name="expires_at" id="expires_at" value="{{ old('expires_at', $batch->expires_at ? $batch->expires_at->format('Y-m-d') : '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        <p class="text-xs text-gray-500 mt-1">Empty means no expiry. A date in the past stops the codes.</p>
                        @error('expires_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="notes" class="block text-sm font-semibold text-gray-700">Note (optional)</label>
                        <input type="text" name="notes" id="notes" value="{{ old('notes', $batch->notes) }}" maxlength="255" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ route('admin.coupons.show', $batch) }}" class="text-sm font-medium text-gray-600 hover:text-black">Cancel</a>
                    <button type="submit" class="rounded-md bg-black px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-gray-800">Save changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection
