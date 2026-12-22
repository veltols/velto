@props(['placement'])
@php($ad = \App\Models\Ad::pickFor($placement))
@if($ad)
    <style>
        .vad-frame{display:block;position:relative;width:100%;aspect-ratio:4/1;overflow:hidden;border-radius:6px;background:#f3f4f6}
        .vad-frame picture{display:block;width:100%;height:100%}.vad-frame img{display:block;width:100%;height:100%;object-fit:cover}
        .vad-label{position:absolute;top:6px;right:6px;background:rgba(255,255,255,.92);color:#374151;font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:2px 7px;border-radius:3px;pointer-events:none}
        @media (max-width:767px){.vad-frame.vad-has-mobile{aspect-ratio:8/5}}
    </style>
    <aside aria-label="Advertisement" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" style="margin-top:32px;margin-bottom:32px;">
        <a href="{{ route('ad.go', $ad) }}" target="_blank" rel="sponsored nofollow noopener"
           onclick="if(window.gtag){gtag('event','ad_click',{ad_name:{{ \Illuminate\Support\Js::from($ad->name) }},ad_placement:'{{ $placement }}'})}"
           style="display:block">
            <span class="vad-frame {{ $ad->mobile_image_path ? 'vad-has-mobile' : '' }}">
                <picture>
                    @if($ad->mobile_image_path)
                        <source media="(max-width: 767px)" srcset="{{ $ad->mobileImageUrl() }}">
                    @endif
                    <img src="{{ $ad->imageUrl() }}" alt="{{ $ad->alt_text ?: $ad->name }}" loading="lazy" decoding="async">
                </picture>
                <span class="vad-label">{{ $ad->label }}</span>
            </span>
        </a>
    </aside>
@endif
