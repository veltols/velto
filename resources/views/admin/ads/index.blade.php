@extends('layouts.admin')

@section('header', 'Ads')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900">Ads</h2>
                <p class="text-sm text-gray-500 mt-1">Banners for other websites (like Yolkar.com) shown on your pages. Clicks are counted.</p>
            </div>
            <a href="{{ route('admin.ads.create') }}" class="inline-flex items-center gap-x-2 rounded-md bg-black px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-gray-800 transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                New Ad
            </a>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ad</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Shows on</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Dates</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Clicks</th>
                            <th class="px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($ads as $ad)
                            @php($status = $ad->statusLabel())
                            <tr class="hover:bg-gray-50/70">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $ad->imageUrl() }}" alt="" class="h-10 w-24 rounded object-cover border border-gray-200">
                                        <div>
                                            <a href="{{ route('admin.ads.edit', $ad) }}" class="font-semibold text-gray-900 text-sm hover:underline">{{ $ad->name }}</a>
                                            <p class="text-xs text-gray-500 truncate" style="max-width:220px;">{{ $ad->link_url }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ \App\Models\Ad::PLACEMENTS[$ad->placement] ?? $ad->placement }}</td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    {{ $ad->starts_at ? $ad->starts_at->format('d M Y') : 'Any time' }}
                                    to {{ $ad->ends_at ? $ad->ends_at->format('d M Y') : 'no end' }}
                                </td>
                                <td class="px-6 py-4 text-sm font-semibold text-gray-900">{{ number_format($ad->clicks) }}</td>
                                <td class="px-6 py-4">
                                    @if($status === 'Live')
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Live</span>
                                    @elseif($status === 'Paused')
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Paused</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600">{{ $status }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right text-sm whitespace-nowrap">
                                    <a href="{{ route('admin.ads.edit', $ad) }}" class="text-gray-700 hover:text-black font-medium">Edit</a>
                                    <form action="{{ route('admin.ads.toggle', $ad) }}" method="POST" class="inline">@csrf @method('PATCH')
                                        <button type="submit" class="ml-3 text-gray-700 hover:text-black font-medium">{{ $ad->is_active ? 'Pause' : 'Resume' }}</button>
                                    </form>
                                    <form action="{{ route('admin.ads.destroy', $ad) }}" method="POST" class="inline" onsubmit="return confirm('Delete this ad?')">@csrf @method('DELETE')
                                        <button type="submit" class="ml-3 text-red-600 hover:text-red-800 font-medium">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">No ads yet. Press "New Ad" to add the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
