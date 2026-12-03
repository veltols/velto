@props(['heading', 'intro' => null])
<x-app-layout>
    <style>
        .policy-page h2 { font-family: 'Playfair Display', Georgia, serif; font-size: 1.25rem; font-weight: 700; color: #111827; margin: 2.25rem 0 0.75rem; }
        .policy-page p { margin: 0 0 1rem; line-height: 1.8; color: #4b5563; font-size: 0.95rem; }
        .policy-page ul { list-style: disc; margin: 0 0 1rem; padding-left: 1.25rem; line-height: 1.8; color: #4b5563; font-size: 0.95rem; }
        .policy-page li { margin-bottom: 0.4rem; }
        .policy-page a { color: #111827; text-decoration: underline; }
        .policy-page strong { color: #111827; }
        .policy-page table { width: 100%; border-collapse: collapse; margin: 0 0 1.25rem; font-size: 0.9rem; }
        .policy-page th, .policy-page td { text-align: left; padding: 0.65rem 0.75rem; border-bottom: 1px solid #e5e7eb; color: #4b5563; vertical-align: top; }
        .policy-page th { color: #111827; width: 38%; font-weight: 600; }
    </style>

    <div class="bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
            <h1 class="text-3xl font-serif font-bold text-gray-900 mb-3">{{ $heading }}</h1>
            @if($intro)
                <p class="text-gray-600 leading-relaxed mb-6" style="font-size: 1.05rem;">{{ $intro }}</p>
            @endif
            <div class="policy-page">
                {{ $slot }}
            </div>
        </div>
    </div>
</x-app-layout>
