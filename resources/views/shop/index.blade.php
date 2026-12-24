<x-app-layout>
    @section('title', isset($category) ? $category->name . ' in Pakistan – Handmade Leather, COD' : "Shop Men's Leather Shoes – Handmade in Lahore, COD")
    @section('title_suffix', 'Velto')
    @section('meta_description', isset($category)
        ? \App\Support\Seo::categoryDescription($category->name, $category->description, $fromPrice ?? null)
        : "Shop handmade men's leather loafers, suede loafers, formal shoes and slippers from Lahore. Cash on delivery across Pakistan, 7-day exchange.")
    @section('canonical_url', url()->current() . ($products->currentPage() > 1 ? '?page=' . $products->currentPage() : ''))
    @section('og_image', url('images/banner-shoes-wide.png'))
    <style>
        .desktop-filter-force { display: none; }
        .mobile-filter-force { display: block; }

        @media (min-width: 1024px) {
            .desktop-filter-force { display: block !important; }
            .mobile-filter-force { display: none !important; }
        }
    </style>
    <div class="bg-gray-50 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Breadcrumbs -->
            <nav class="flex mb-8" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-2">
                    <li class="inline-flex items-center">
                        <a href="{{ route('home') }}" class="inline-flex items-center text-xs font-bold uppercase tracking-widest text-gray-400 hover:text-black transition">
                            Home
                        </a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <span class="text-gray-300 mx-2">/</span>
                            <a href="{{ route('shop.index') }}" class="text-xs font-bold uppercase tracking-widest {{ !isset($category) ? 'text-black' : 'text-gray-400 hover:text-black transition' }}">
                                Shop
                            </a>
                        </div>
                    </li>
                    @if(isset($category))
                    <li aria-current="page">
                        <div class="flex items-center">
                            <span class="text-gray-300 mx-2">/</span>
                            <span class="text-xs font-bold uppercase tracking-widest text-black">{{ $category->name }}</span>
                        </div>
                    </li>
                    @endif
                </ol>
            </nav>

            <div class="flex flex-col lg:flex-row gap-8" x-data="{ mobileFiltersOpen: false, gridView: localStorage.getItem('velto_shop_grid') || '2' }">
                
                <!-- MOBILE FILTER SECTION (Button + Drawer) -->
                <div class="mobile-filter-force lg:hidden">
                    <!-- Toggle Button -->
                    <div class="mb-4">
                        <button @click="mobileFiltersOpen = !mobileFiltersOpen" class="w-full flex items-center justify-center space-x-2 bg-white border border-gray-200 px-4 py-3 text-sm font-bold uppercase tracking-widest text-gray-900 shadow-sm hover:bg-gray-50">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
                            <span>Filters</span>
                        </button>
                    </div>

                    <!-- Slide-out Drawer -->
                    <div class="fixed inset-0 z-50 flex" 
                         x-show="mobileFiltersOpen" 
                         style="display: none;"
                         x-transition:enter="transition-opacity ease-linear duration-300" 
                         x-transition:enter-start="opacity-0" 
                         x-transition:enter-end="opacity-100" 
                         x-transition:leave="transition-opacity ease-linear duration-300" 
                         x-transition:leave-start="opacity-100" 
                         x-transition:leave-end="opacity-0">
                        
                        <div class="fixed inset-0 bg-transparent" @click="mobileFiltersOpen = false" aria-hidden="true"></div>

                        <div class="relative w-full max-w-xs h-full ml-auto bg-white p-6 shadow-xl overflow-y-auto transform transition ease-in-out duration-300"
                             x-transition:enter="transition ease-in-out duration-300 transform" 
                             x-transition:enter-start="translate-x-full" 
                             x-transition:enter-end="translate-x-0" 
                             x-transition:leave="transition ease-in-out duration-300 transform" 
                             x-transition:leave-start="translate-x-0" 
                             x-transition:leave-end="translate-x-full">
                            
                            <div class="flex items-center justify-between mb-6">
                                <h2 class="text-lg font-medium text-gray-900">Filters</h2>
                                <button @click="mobileFiltersOpen = false" class="-mr-2 w-10 h-10 bg-white p-2 rounded-md flex items-center justify-center text-gray-400 hover:bg-gray-50">
                                    <span class="sr-only">Close menu</span>
                                    <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <!-- Filter Form (Mobile) -->
                            <form action="{{ url()->current() }}" method="GET">
                                @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                                <div class="flex justify-between items-center mb-6">
                                    <h2 class="font-serif text-xl font-bold text-gray-900">Filters</h2>
                                    @if(request()->anyFilled(['min_price', 'max_price', 'sizes', 'colors', 'sort', 'stock']))
                                        <a href="{{ url()->current() }}" class="text-xs font-bold uppercase tracking-wider text-gray-900 hover:text-black transition underline">Clear All</a>
                                    @endif
                                </div>
                                <div class="mb-8">
                                    <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Categories</h3>
                                    <div class="max-h-60 overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-gray-200 scrollbar-track-transparent">
                                        <ul class="space-y-4">
                                            <li><a href="{{ route('shop.index') }}" class="flex items-center text-sm group"><span class="w-2 h-2 rounded-full {{ !isset($category) ? 'bg-black' : 'bg-transparent border border-gray-300 group-hover:border-black' }} mr-4 transition-all"></span><span class="{{ !isset($category) ? 'font-medium text-black' : 'text-gray-600 group-hover:text-black' }} transition-colors">All Products</span></a></li>
                                            @foreach($categories as $cat)
                                                <li><a href="{{ route('shop.category', $cat->slug) }}" class="flex items-center text-sm group"><span class="w-2 h-2 rounded-full {{ (isset($category) && $category->id == $cat->id) ? 'bg-black' : 'bg-transparent border border-gray-300 group-hover:border-black' }} mr-4 transition-all"></span><span class="{{ (isset($category) && $category->id == $cat->id) ? 'font-medium text-black' : 'text-gray-600 group-hover:text-black' }} transition-colors">{{ $cat->name }}</span></a></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
@include("shop._stock-filter")
                                <div class="mb-8">
                                    <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Sort By</h3>
                                    <div class="relative">
                                        <select name="sort" onchange="this.form.submit()" class="w-full appearance-none bg-transparent border border-gray-200 rounded-sm text-sm px-4 py-3 focus:border-black focus:ring-0 cursor-pointer">
                                            <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>New Arrivals</option>
                                            <option value="price_low" {{ request('sort') == 'price_low' ? 'selected' : '' }}>Price: Low to High</option>
                                            <option value="price_high" {{ request('sort') == 'price_high' ? 'selected' : '' }}>Price: High to Low</option>
                                        </select>
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-700"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg></div>
                                    </div>
                                </div>
                                <div class="mb-8">
                                    <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Price Range</h3>
                                    <div class="flex items-center space-x-4">
                                        <div class="relative w-full"><span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rs.</span><input type="number" name="min_price" value="{{ request('min_price', $minPrice) }}" class="w-full pl-9 pr-3 py-2.5 border border-gray-200 rounded-sm text-sm focus:border-black focus:ring-0" placeholder="Min"></div>
                                        <span class="text-gray-300">—</span>
                                        <div class="relative w-full"><span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rs.</span><input type="number" name="max_price" value="{{ request('max_price', $maxPrice) }}" class="w-full pl-9 pr-3 py-2.5 border border-gray-200 rounded-sm text-sm focus:border-black focus:ring-0" placeholder="Max"></div>
                                    </div>
                                </div>
                                @if($sizes->count() > 0)
                                    <div class="mb-8">
                                        <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Size</h3>
                                        <div class="max-h-48 overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-gray-200 scrollbar-track-transparent">
                                            <div class="grid grid-cols-3 gap-3">
                                                @foreach($sizes as $size)
                                                    <label class="cursor-pointer">
                                                        <input type="checkbox" name="sizes[]" value="{{ $size }}" {{ in_array($size, request('sizes', [])) ? 'checked' : '' }} class="peer sr-only">
                                                        <div class="w-full py-3 text-xs font-bold text-center border border-gray-200 rounded-sm peer-checked:bg-black peer-checked:text-white peer-checked:border-black hover:border-black transition duration-200">{{ $size }}</div>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                @if($colors->count() > 0)
                                    <div class="mb-8">
                                        <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Color</h3>
                                        <div class="max-h-48 overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-gray-200 scrollbar-track-transparent">
                                            <div class="space-y-4">
                                                @foreach($colors as $color)
                                                    <label class="flex items-center cursor-pointer group">
                                                        <div class="relative mr-4">
                                                             <input type="checkbox" name="colors[]" value="{{ $color }}" {{ in_array($color, request('colors', [])) ? 'checked' : '' }} class="peer sr-only">
                                                             <div class="w-5 h-5 border border-gray-300 rounded-sm flex items-center justify-center peer-checked:bg-black peer-checked:border-black transition"><svg class="w-3 h-3 text-white opacity-0 peer-checked:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg></div>
                                                        </div>
                                                        <span class="text-sm text-gray-600 group-hover:text-black transition uppercase tracking-wide font-medium">{{ $color }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <button type="submit" class="w-full bg-black text-white py-4 text-xs font-bold uppercase tracking-[0.2em] hover:bg-gray-800 transition transform active:scale-95">Apply Filter</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- DESKTOP FILTER SECTION (Static Sidebar) -->
                <div class="desktop-filter-force w-1/4">
                    <div class="bg-white p-6 shadow-sm border border-gray-100 rounded-sm sticky top-24">
                        <form action="{{ url()->current() }}" method="GET">
                            @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                            <div class="flex justify-between items-center mb-6">
                                <h2 class="font-serif text-xl font-bold text-gray-900">Filters</h2>
                                @if(request()->anyFilled(['min_price', 'max_price', 'sizes', 'colors', 'sort', 'stock']))
                                    <a href="{{ url()->current() }}" class="text-xs font-bold uppercase tracking-wider text-gray-900 hover:text-black transition underline">Clear All</a>
                                @endif
                            </div>
                            <!-- Categories -->
                            <div class="mb-8">
                                <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Categories</h3>
                                <div class="max-h-60 overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-gray-200 scrollbar-track-transparent">
                                    <ul class="space-y-4">
                                        <li><a href="{{ route('shop.index') }}" class="flex items-center text-sm group"><span class="w-2 h-2 rounded-full {{ !isset($category) ? 'bg-black' : 'bg-transparent border border-gray-300 group-hover:border-black' }} mr-4 transition-all"></span><span class="{{ !isset($category) ? 'font-medium text-black' : 'text-gray-600 group-hover:text-black' }} transition-colors">All Products</span></a></li>
                                        @foreach($categories as $cat)
                                            <li><a href="{{ route('shop.category', $cat->slug) }}" class="flex items-center text-sm group"><span class="w-2 h-2 rounded-full {{ (isset($category) && $category->id == $cat->id) ? 'bg-black' : 'bg-transparent border border-gray-300 group-hover:border-black' }} mr-4 transition-all"></span><span class="{{ (isset($category) && $category->id == $cat->id) ? 'font-medium text-black' : 'text-gray-600 group-hover:text-black' }} transition-colors">{{ $cat->name }}</span></a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <!-- Sort By -->
@include("shop._stock-filter")
                            <div class="mb-8">
                                <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Sort By</h3>
                                <div class="relative">
                                    <select name="sort" onchange="this.form.submit()" class="w-full appearance-none bg-transparent border border-gray-200 rounded-sm text-sm px-4 py-3 focus:border-black focus:ring-0 cursor-pointer">
                                        <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>New Arrivals</option>
                                        <option value="price_low" {{ request('sort') == 'price_low' ? 'selected' : '' }}>Price: Low to High</option>
                                        <option value="price_high" {{ request('sort') == 'price_high' ? 'selected' : '' }}>Price: High to Low</option>
                                    </select>
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-700"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg></div>
                                </div>
                            </div>
                            <!-- Price Filter -->
                            <div class="mb-8">
                                <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Price Range</h3>
                                <div class="flex items-center space-x-4">
                                    <div class="relative w-full"><span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rs.</span><input type="number" name="min_price" value="{{ request('min_price', $minPrice) }}" class="w-full pl-9 pr-3 py-2.5 border border-gray-200 rounded-sm text-sm focus:border-black focus:ring-0" placeholder="Min"></div>
                                    <span class="text-gray-300">—</span>
                                    <div class="relative w-full"><span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rs.</span><input type="number" name="max_price" value="{{ request('max_price', $maxPrice) }}" class="w-full pl-9 pr-3 py-2.5 border border-gray-200 rounded-sm text-sm focus:border-black focus:ring-0" placeholder="Max"></div>
                                </div>
                            </div>
                            <!-- Size Filter -->
                            @if($sizes->count() > 0)
                                <div class="mb-8">
                                    <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Size</h3>
                                    <div class="max-h-48 overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-gray-200 scrollbar-track-transparent">
                                        <div class="grid grid-cols-3 gap-3">
                                            @foreach($sizes as $size)
                                                <label class="cursor-pointer">
                                                    <input type="checkbox" name="sizes[]" value="{{ $size }}" {{ in_array($size, request('sizes', [])) ? 'checked' : '' }} class="peer sr-only">
                                                    <div class="w-full py-3 text-xs font-bold text-center border border-gray-200 rounded-sm peer-checked:bg-black peer-checked:text-white peer-checked:border-black hover:border-black transition duration-200">{{ $size }}</div>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                            <!-- Color Filter -->
                            @if($colors->count() > 0)
                                <div class="mb-8">
                                    <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Color</h3>
                                    <div class="max-h-48 overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-gray-200 scrollbar-track-transparent">
                                        <div class="space-y-4">
                                            @foreach($colors as $color)
                                                <label class="flex items-center cursor-pointer group">
                                                    <div class="relative mr-4">
                                                         <input type="checkbox" name="colors[]" value="{{ $color }}" {{ in_array($color, request('colors', [])) ? 'checked' : '' }} class="peer sr-only">
                                                         <div class="w-5 h-5 border border-gray-300 rounded-sm flex items-center justify-center peer-checked:bg-black peer-checked:border-black transition"><svg class="w-3 h-3 text-white opacity-0 peer-checked:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg></div>
                                                    </div>
                                                    <span class="text-sm text-gray-600 group-hover:text-black transition uppercase tracking-wide font-medium">{{ $color }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                            <button type="submit" class="w-full bg-black text-white py-4 text-xs font-bold uppercase tracking-[0.2em] hover:bg-gray-800 transition transform active:scale-95">Apply Filter</button>
                        </form>
                    </div>
                </div>

                <!-- Product Grid -->
                <div class="w-full lg:w-3/4">
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-gray-200/80 pb-4">
                        <div>
                            <h1 class="text-xl sm:text-2xl font-serif font-bold text-gray-900">
                                @if(request('search'))
                                    Search: "{{ request('search') }}"
                                @elseif(isset($category))
                                    {{ $category->name }}
                                @else
                                    Men's Leather Shoes
                                @endif
                            </h1>
                            <span class="text-xs text-gray-500 font-medium">{{ $products->total() }} Products</span>
                            @if(isset($category) && $category->description && !request('search'))
                                <p class="mt-2 text-sm text-gray-600 leading-relaxed max-w-2xl">{{ $category->description }}</p>
                            @endif
                        </div>

                        <!-- Grid View Toggle Controls -->
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider hidden sm:inline">View:</span>
                            <div class="flex items-center bg-gray-100 p-0.5 rounded border border-gray-200">
                                <!-- 2-Column Grid (Default on mobile, matching Related section) -->
                                <button 
                                    type="button" 
                                    @click="gridView = '2'; localStorage.setItem('velto_shop_grid', '2')" 
                                    class="p-1.5 rounded transition-all duration-150 focus:outline-none flex items-center justify-center cursor-pointer"
                                    :class="gridView === '2' ? 'bg-white text-black shadow-xs' : 'text-gray-400 hover:text-gray-700'"
                                    title="2 Columns Grid View"
                                    aria-label="2 Columns Grid View"
                                >
                                    <!-- 2 Column Grid Icon -->
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5v-3zM2.5 2a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5h-3zm6.5.5A1.5 1.5 0 0 1 10.5 1h3A1.5 1.5 0 0 1 15 2.5v3A1.5 1.5 0 0 1 13.5 7h-3A1.5 1.5 0 0 1 9 5.5v-3zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5h-3zM1 10.5A1.5 1.5 0 0 1 2.5 9h3A1.5 1.5 0 0 1 7 10.5v3A1.5 1.5 0 0 1 5.5 15h-3A1.5 1.5 0 0 1 1 13.5v-3zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5h-3zm6.5.5A1.5 1.5 0 0 1 10.5 9h3a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5h-3A1.5 1.5 0 0 1 9 13.5v-3zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5h-3z"/>
                                    </svg>
                                </button>

                                <!-- 1-Column Single View -->
                                <button 
                                    type="button" 
                                    @click="gridView = '1'; localStorage.setItem('velto_shop_grid', '1')" 
                                    class="p-1.5 rounded transition-all duration-150 focus:outline-none flex items-center justify-center cursor-pointer"
                                    :class="gridView === '1' ? 'bg-white text-black shadow-xs' : 'text-gray-400 hover:text-gray-700'"
                                    title="1 Column View"
                                    aria-label="1 Column View"
                                >
                                    <!-- 1 Column Stack Icon -->
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M2.5 2A1.5 1.5 0 0 0 1 3.5v2A1.5 1.5 0 0 0 2.5 7h11A1.5 1.5 0 0 0 15 5.5v-2A1.5 1.5 0 0 0 13.5 2h-11zM2 3.5a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-2zm0 6A1.5 1.5 0 0 1 2.5 8h11a1.5 1.5 0 0 1 1.5 1.5v2a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 1 11.5v-2zm1.5-.5a.5.5 0 0 0-.5.5v2a.5.5 0 0 0 .5.5h11a.5.5 0 0 0 .5-.5v-2a.5.5 0 0 0-.5-.5h-11z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <x-ad-slot placement="shop" />

                    @if($products->count() > 0)
                        <div 
                            class="grid gap-y-6 sm:gap-y-10 transition-all duration-200"
                            :class="gridView === '1' 
                                ? 'grid-cols-1 gap-x-6' 
                                : 'grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-x-3 sm:gap-x-6'"
                        >
                            @foreach($products as $product)
                                <x-product-card :product="$product" />
                            @endforeach
                        </div>

                        <div class="mt-8">
                            {{ $products->appends(request()->query())->links() }}
                        </div>
                    @else
                        <div class="bg-white p-12 text-center rounded-lg shadow-sm">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No products found</h3>
                            <p class="mt-1 text-sm text-gray-500">Try adjusting your search or filter.</p>
                            <div class="mt-6">
                                <a href="{{ route('shop.index') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-black hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-black">
                                    Clear Filters
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
