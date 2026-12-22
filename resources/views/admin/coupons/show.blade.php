@extends('layouts.admin')

@section('header', 'Promo Codes')

@section('content')
    <div class="space-y-6">
        <div class="flex items-center space-x-2 text-sm text-gray-500">
            <a href="{{ route('admin.coupons.index') }}" class="hover:text-black">Promo Codes</a>
            <span>/</span>
            <span class="text-gray-900 font-medium">{{ $batch->name }}</span>
        </div>

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900">{{ $batch->name }}</h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $batch->discount_label }}
                    @if($batch->min_order) &middot; min order Rs. {{ number_format($batch->min_order) }} @endif
                    &middot; {{ $batch->expires_at ? 'valid until ' . $batch->expires_at->format('d M Y') : 'no expiry' }}
                    &middot; {{ $batch->uses_label }}
                    &middot; {{ $usesTotal }} {{ \Illuminate\Support\Str::plural('order', $usesTotal) }} so far ({{ $used }} of {{ $total }} {{ \Illuminate\Support\Str::plural('code', $total) }} used)
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.coupons.edit', $batch) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-900 hover:bg-gray-50">Edit discount</a>
                <a href="{{ route('admin.coupons.download', $batch) }}" class="inline-flex items-center rounded-md bg-black px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">Download CSV</a>
                <form action="{{ route('admin.coupons.toggle', $batch) }}" method="POST">
                    @csrf @method('PATCH')
                    <button type="submit" class="rounded-md bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-200">{{ $batch->is_active ? 'Pause batch' : 'Activate batch' }}</button>
                </form>
                <form action="{{ route('admin.coupons.destroy', $batch) }}" method="POST" onsubmit="return confirm('Delete this whole batch and all its codes?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="rounded-md bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-100">Delete</button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-gray-900">Add more codes to this batch</h3>
            <p class="text-xs text-gray-500 mt-1">The new codes get the same discount and rules as this batch. Codes that already exist are never repeated.</p>
            <form action="{{ route('admin.coupons.add-codes', $batch) }}" method="POST" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                @csrf
                @if($batch->prefix !== 'MANUAL')
                    <div>
                        <label for="add_count" class="block text-xs font-semibold text-gray-700">Make random {{ $batch->prefix }}- codes</label>
                        <input type="number" min="1" max="5000" name="count" id="add_count" value="{{ old('count') }}" placeholder="How many? e.g. 200" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                        @error('count') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif
                <div class="{{ $batch->prefix === 'MANUAL' ? 'sm:col-span-2' : '' }}">
                    <label for="add_manual" class="block text-xs font-semibold text-gray-700">{{ $batch->prefix === 'MANUAL' ? 'Type the new codes' : 'Or type your own codes' }} (one per line)</label>
                    <textarea name="manual_codes" id="add_manual" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm font-mono uppercase">{{ old('manual_codes') }}</textarea>
                    @error('manual_codes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @if($batch->prefix === 'MANUAL') @error('count') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror @endif
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-md bg-black px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">Add codes</button>
                </div>
            </form>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <form method="GET" class="flex flex-col sm:flex-row gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search a code..." class="flex-1 border border-gray-300 rounded-md text-sm py-2 px-3 focus:ring-black focus:border-black uppercase placeholder:normal-case">
                <select name="status" onchange="this.form.submit()" class="sm:w-44 py-2 border border-gray-300 rounded-md text-sm focus:ring-black focus:border-black">
                    <option value="">All codes</option>
                    <option value="unused" {{ request('status') === 'unused' ? 'selected' : '' }}>Unused</option>
                    <option value="used" {{ request('status') === 'used' ? 'selected' : '' }}>Used</option>
                </select>
                <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">Filter</button>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Code</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Last used</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Last order</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($coupons as $coupon)
                            <tr>
                                <td class="px-6 py-3 text-sm font-mono font-semibold text-gray-900">{{ $coupon->code }}</td>
                                <td class="px-6 py-3 text-sm">
                                    @php $limit = $batch->uses_per_code; @endphp
                                    @if($limit !== null && $coupon->uses_count >= $limit)
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600">{{ $limit === 1 ? 'Used' : 'Finished (' . $coupon->uses_count . '/' . $limit . ')' }}</span>
                                    @elseif($coupon->uses_count > 0)
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">{{ $coupon->uses_count }}{{ $limit ? '/' . $limit : '' }} used</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Unused</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-sm text-gray-600">{{ $coupon->used_at ? $coupon->used_at->format('d M Y, h:i A') : '-' }}</td>
                                <td class="px-6 py-3 text-sm">
                                    @if($coupon->order)
                                        <a href="{{ route('admin.orders.show', $coupon->order_id) }}" class="text-gray-900 underline hover:text-black">{{ $coupon->order->order_number }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500">No codes found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($coupons->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $coupons->links() }}</div>
            @endif
        </div>
    </div>
@endsection
