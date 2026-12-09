@props(['sets' => []])
@php
    $railId = 'hr' . substr(md5(uniqid('', true)), 0, 6);
    $imageUrl = function ($product) {
        $img = $product->primaryImage ?: $product->images->first();
        if (!$img) {
            return asset('images/hero-shoes.png');
        }
        return \App\Helpers\ImageHelper::thumb($img->image_path, 480);
    };
@endphp

@if(count($sets) > 0)
<section class="hr-section" aria-label="Shoes on the rail"
         x-data="{ tab: '{{ array_key_first($sets) }}' }">
    <style>
        .hr-section { background: #fff; padding: 56px 0 64px; overflow: hidden; }
        .hr-eyebrow { text-align: center; font-size: 11px; letter-spacing: .3em; text-transform: uppercase; color: #9ca3af; font-weight: 700; margin: 0 0 6px; }
        .hr-title { text-align: center; font-family: 'Playfair Display', Georgia, serif; font-size: clamp(1.6rem, 3.2vw, 2.4rem); font-weight: 700; color: #111827; margin: 0 0 22px; }
        .hr-tabs { display: flex; justify-content: center; flex-wrap: wrap; gap: 4px 0; margin: 0 0 34px; padding: 0 16px; }
        .hr-tab { background: none; border: 0; cursor: pointer; padding: 6px 16px; font-size: 12px; letter-spacing: .16em; text-transform: uppercase; color: #6b7280; font-weight: 600; position: relative; transition: color .2s; }
        .hr-tab + .hr-tab::before { content: ''; position: absolute; left: 0; top: 50%; width: 1px; height: 14px; margin-top: -7px; background: #d1d5db; }
        .hr-tab:hover { color: #111827; }
        .hr-tab[aria-selected="true"] { color: #111827; }
        .hr-tab[aria-selected="true"]::after { content: ''; position: absolute; left: 16px; right: 16px; bottom: 0; height: 2px; background: #111827; }

        .hr-scroll { overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; -webkit-overflow-scrolling: touch; padding: 0 12px 6px; }
        .hr-scroll::-webkit-scrollbar { display: none; }
        .hr-rail { position: relative; display: flex; gap: 16px; width: max-content; margin: 0 auto; padding: 0 22px 8px; }
        /* the metal rod */
        .hr-rail::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 13px; border-radius: 7px; z-index: 1;
            background: linear-gradient(180deg, #f8fafb 0%, #c3cbd2 30%, #8e99a3 52%, #dfe4e8 74%, #aeb7bf 100%);
            box-shadow: 0 5px 8px -3px rgba(15,23,42,.28), inset 0 -1px 1px rgba(255,255,255,.5); }
        /* end caps */
        .hr-cap { position: absolute; top: -7px; width: 20px; height: 27px; border-radius: 6px; z-index: 3;
            background: linear-gradient(90deg, #8d98a2 0%, #eef1f4 38%, #b3bcc4 62%, #7d8892 100%); box-shadow: 0 3px 6px rgba(15,23,42,.3); }
        .hr-cap--l { left: -4px; } .hr-cap--r { right: -4px; }

        .hr-item { position: relative; flex: 0 0 clamp(170px, 26vw, 230px); padding-top: 26px; scroll-snap-align: center; background: none; border: 0; cursor: pointer; text-align: center; font: inherit; color: inherit;
            animation: hr-drop .65s cubic-bezier(.2,.8,.25,1) both; }
        .hr-item:nth-child(2) { animation-delay: .07s; } .hr-item:nth-child(3) { animation-delay: .14s; }
        .hr-item:nth-child(4) { animation-delay: .21s; } .hr-item:nth-child(5) { animation-delay: .28s; } .hr-item:nth-child(6) { animation-delay: .35s; }
        /* hook: ring on the rod and a short wire down to the card */
        .hr-hook { position: absolute; top: 3px; left: 50%; width: 10px; height: 10px; margin-left: -5px; border: 2px solid #6b7682; border-radius: 50%; background: #e5e9ed; z-index: 4; }
        .hr-wire { position: absolute; top: 12px; left: 50%; width: 2px; height: 20px; margin-left: -1px; background: linear-gradient(#9aa5af, #6b7682); z-index: 2; }
        .hr-swing { transform-origin: 50% -22px; transition: transform .3s; }
        .hr-item:hover .hr-swing, .hr-item:focus-visible .hr-swing { animation: hr-sway 1.5s ease-in-out; }
        .hr-card { background: #fff; border: 1px solid #e5e7eb; box-shadow: 0 10px 18px -10px rgba(15,23,42,.35); padding: 6px 6px 10px; }
        .hr-photo { aspect-ratio: 1 / 1; background: #f3f4f6; overflow: hidden; }
        .hr-photo img { width: 100%; height: 100%; object-fit: contain; display: block; background: #fff; transition: transform .5s; }
        .hr-item:hover .hr-photo img { transform: scale(1.05); }
        .hr-name { margin: 9px 4px 3px; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: #111827; line-height: 1.35; font-weight: 600; height: 2.7em; overflow: hidden; display: -webkit-box !important; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .hr-price { font-size: 12px; color: #4b5563; }
        .hr-price s { color: #9ca3af; margin-right: 6px; }
        .hr-price b { color: #111827; font-weight: 600; }
        .hr-tag { position: absolute; top: 34px; left: 0; background: #111827; color: #fff; font-size: 9px; letter-spacing: .12em; font-weight: 700; padding: 3px 7px; text-transform: uppercase; z-index: 5; }

        .hr-foot { text-align: center; margin-top: 30px; padding: 0 16px; }
        .hr-foot p { font-size: 15px; font-weight: 600; color: #111827; margin: 0 0 16px; }
        .hr-btn { display: inline-block; background: #111827; color: #fff; padding: 14px 42px; font-size: 12px; letter-spacing: .2em; text-transform: uppercase; font-weight: 700; box-shadow: 0 10px 20px -8px rgba(15,23,42,.5); transition: background .2s, transform .2s; }
        .hr-btn:hover { background: #000; transform: translateY(-2px); }
        .hr-dots { display: none; justify-content: center; gap: 7px; margin-top: 14px; }
        .hr-dot { width: 7px; height: 7px; border-radius: 9999px; background: #d1d5db; border: 0; padding: 0; transition: all .25s; }
        .hr-dot.is-on { width: 22px; background: #111827; }

        @keyframes hr-drop { 0% { opacity: 0; transform: translateY(-34px) rotate(-3deg); } 60% { opacity: 1; transform: translateY(4px) rotate(1deg); } 100% { opacity: 1; transform: translateY(0) rotate(0); } }
        @keyframes hr-sway { 0% { transform: rotate(0); } 25% { transform: rotate(3.2deg); } 55% { transform: rotate(-2.2deg); } 80% { transform: rotate(1deg); } 100% { transform: rotate(0); } }
        @media (min-width: 1024px) {
            .hr-scroll { overflow: visible; padding: 0 24px 6px; }
            .hr-rail { width: 100%; max-width: 1640px; box-sizing: border-box; justify-content: center; padding: 0 30px 8px; }
            .hr-item { flex: 0 0 calc((100% - 60px - 80px) / 6); max-width: 260px; }
        }
        @media (max-width: 767px) {
            .hr-section { padding: 40px 0 48px; }
            .hr-scroll { padding: 0 calc(50vw - 33vw); }
            .hr-rail { margin: 0; }
            .hr-item { flex: 0 0 66vw; max-width: 280px; }
            .hr-name { font-size: 12px; }
            .hr-dots { display: flex; }
        }
        @media (prefers-reduced-motion: reduce) { .hr-item, .hr-item:hover .hr-swing { animation: none !important; } }
    </style>

    <p class="hr-eyebrow">The Velto Rail</p>
    <h2 class="hr-title">Hand-picked Shoes</h2>

    <div class="hr-tabs" role="tablist">
        @foreach($sets as $key => $set)
            <button type="button" class="hr-tab" role="tab" :aria-selected="tab === '{{ $key }}' ? 'true' : 'false'" @click="tab = '{{ $key }}'">{{ $set['label'] }}</button>
        @endforeach
    </div>

    @foreach($sets as $key => $set)
        <div x-show="tab === '{{ $key }}'" x-cloak role="tabpanel"
             x-data="{ i: 0 }">
            <div class="hr-scroll" @scroll.passive="const c = $el.querySelector('.hr-item'); if (c) i = Math.round($el.scrollLeft / (c.offsetWidth + 16))">
                <div class="hr-rail">
                    <span class="hr-cap hr-cap--l"></span><span class="hr-cap hr-cap--r"></span>
                    @foreach($set['products'] as $product)
                        <button type="button" class="hr-item"
                                @click="$dispatch('open-quick-view', { id: {{ $product->id }} })" aria-label="Quick view: {{ $product->name }}">
                            <span class="hr-hook"></span><span class="hr-wire"></span>
                            <span class="hr-swing" style="display:block;">
                                @if($product->isOnSale())<span class="hr-tag">Sale</span>@endif
                                <span class="hr-card" style="display:block;">
                                    <span class="hr-photo" style="display:block;">
                                        <img src="{{ $imageUrl($product) }}" alt="{{ $product->name }}" width="480" height="480" loading="lazy" decoding="async"
                                             onerror="this.onerror=function(){this.onerror=null;this.src='{{ asset('images/hero-shoes.png') }}';};this.src='{{ \App\Helpers\ImageHelper::full(optional($product->primaryImage ?: $product->images->first())->image_path) }}';">
                                    </span>
                                    <span class="hr-name" style="display:block;">{{ $product->name }}</span>
                                    <span class="hr-price" style="display:block;">
                                        @if($product->isOnSale())
                                            <s>PKR {{ number_format($product->base_price) }}</s><b>PKR {{ number_format($product->sale_price) }}</b>
                                        @else
                                            <b>PKR {{ number_format($product->base_price) }}</b>
                                        @endif
                                    </span>
                                </span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="hr-dots" aria-hidden="true">
                @for($d = 0; $d < count($set['products']); $d++)
                    <span class="hr-dot" :class="{ 'is-on': i === {{ $d }} }"></span>
                @endfor
            </div>
        </div>
    @endforeach

    <div class="hr-foot">
        <p>Pick a pair to take a closer look</p>
        <a href="{{ route('shop.index') }}" class="hr-btn">Shop Now</a>
    </div>
</section>
@endif
