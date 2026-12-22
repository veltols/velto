@extends('layouts.admin')

@section('header', 'Promo Codes')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900">Promo Codes</h2>
                <p class="text-sm text-gray-500 mt-1">Make codes for a partner (for example YOLKAR-X7K2P9) or a public code (for example WELCOME500). You decide how many times each code can be used.</p>
            </div>
            <a href="{{ route('admin.coupons.create') }}" class="inline-flex items-center gap-x-2 rounded-md bg-black px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-gray-800 transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                New Code Batch
            </a>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Batch</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Discount</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Codes</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Valid until</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($batches as $batch)
                            <tr class="hover:bg-gray-50/70">
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.coupons.show', $batch) }}" class="font-semibold text-gray-900 text-sm hover:underline">{{ $batch->name }}</a>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $batch->prefix === 'MANUAL' ? 'Typed by hand' : 'Prefix ' . $batch->prefix . '-' }}</p>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    {{ $batch->discount_label }}
                                    @if($batch->min_order)
                                        <p class="text-xs text-gray-500">Min order Rs. {{ number_format($batch->min_order) }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">@if($batch->uses_per_code === 1)
                                        {{ $batch->used_count }} used / {{ $batch->coupons_count }}
                                    @else
                                        {{ (int) $batch->uses_total }} orders on {{ $batch->coupons_count }} {{ \Illuminate\Support\Str::plural('code', $batch->coupons_count) }}
                                    @endif
                                    <p class="text-xs text-gray-500">{{ $batch->uses_label }}</p></td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ $batch->expires_at ? $batch->expires_at->format('d M Y') : 'No expiry' }}</td>
                                <td class="px-6 py-4">
                                    @if($batch->isExpired())
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600">Expired</span>
                                    @elseif($batch->is_active)
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Active</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Paused</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right text-sm whitespace-nowrap">
                                    <a href="{{ route('admin.coupons.show', $batch) }}" class="text-gray-700 hover:text-black font-medium">Open</a>
                                    <a href="{{ route('admin.coupons.edit', $batch) }}" class="ml-3 text-gray-700 hover:text-black font-medium">Edit</a>
                                    <a href="{{ route('admin.coupons.download', $batch) }}" class="ml-3 text-gray-700 hover:text-black font-medium">Download</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">No promo codes yet. Press "New Code Batch" to make the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
