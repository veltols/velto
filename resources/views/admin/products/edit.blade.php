@extends('layouts.admin')

@section('header', 'Edit Product')

@section('content')
    <div class="max-w-4xl mx-auto">
        <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')
            
            <!-- Basic Info -->
            <div class="bg-white shadow rounded-lg p-6 mb-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Basic Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="col-span-2">
                        <label for="name" class="block text-sm font-medium text-gray-700">Product Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required class="mt-1 block w-full rounded-md shadow-sm sm:text-sm @error('name') border-red-500 @else border-gray-300 focus:border-black focus:ring-black @enderror">
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="category_id" class="block text-sm font-medium text-gray-700">Category</label>
                        <select name="category_id" id="category_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                            <option value="">Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="base_price" class="block text-sm font-medium text-gray-700">Regular Price (PKR)</label>
                        <input type="number" name="base_price" id="base_price" value="{{ old('base_price', $product->base_price) }}" required min="0" class="mt-1 block w-full rounded-md shadow-sm sm:text-sm @error('base_price') border-red-500 @else border-gray-300 focus:border-black focus:ring-black @enderror">
                        @error('base_price')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="sale_price" class="block text-sm font-medium text-gray-700">Sale Price (PKR - Optional)</label>
                        <input type="number" name="sale_price" id="sale_price" value="{{ old('sale_price', $product->sale_price) }}" min="0" class="mt-1 block w-full rounded-md shadow-sm sm:text-sm @error('sale_price') border-red-500 @else border-gray-300 focus:border-black focus:ring-black @enderror">
                        @error('sale_price')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="sku" class="block text-sm font-medium text-gray-700">SKU</label>
                        <input type="text" name="sku" id="sku" value="{{ old('sku', $product->sku) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">
                    </div>

                    <div class="flex items-center mt-6">
                        <input type="checkbox" name="is_featured" id="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }} class="h-4 w-4 text-black focus:ring-black border-gray-300 rounded">
                        <label for="is_featured" class="ml-2 block text-sm text-gray-900">Featured Product</label>
                        
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }} class="h-4 w-4 text-black focus:ring-black border-gray-300 rounded ml-6">
                        <label for="is_active" class="ml-2 block text-sm text-gray-900">Active</label>
                    </div>

                    <div class="col-span-2 rounded-md border border-gray-200 bg-gray-50 p-4">
                        <div class="flex items-center">
                            <input type="checkbox" name="allow_preorder" id="allow_preorder" value="1" {{ old('allow_preorder', $product->allow_preorder ?? false) ? 'checked' : '' }} class="h-4 w-4 text-black focus:ring-black border-gray-300 rounded">
                            <label for="allow_preorder" class="ml-2 block text-sm font-medium text-gray-900">Allow pre-order</label>
                        </div>
                        <p class="mt-1.5 ml-6 text-xs text-gray-500">ON: a size with no stock can still be ordered (made in 2 to 4 days). OFF: that size shows SOLD OUT and cannot be bought.</p>
                    </div>

                    <div class="col-span-2">
                        <label for="description" class="block text-sm font-medium text-gray-700">Short Description</label>
                        <textarea name="description" id="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">{{ old('description', $product->description) }}</textarea>
                    </div>

                    <div class="col-span-2">
                        <label for="long_description" class="block text-sm font-medium text-gray-700">Detailed Description</label>
                        <textarea name="long_description" id="long_description" rows="5" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-black focus:ring-black sm:text-sm">{{ old('long_description', $product->long_description) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Images -->
            <div class="bg-white shadow rounded-lg p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Product Images & Color Association</h3>
                        <p class="text-xs text-gray-500">Assign colors to images so the detail page slider switches images when a customer chooses that color.</p>
                    </div>
                </div>

                @php
                    $availableColors = $product->variants->pluck('color')->filter()->map(fn($c) => trim($c))
                        ->merge($product->images->pluck('color')->filter()->map(fn($c) => trim($c)))
                        ->unique()->values();
                @endphp

                <datalist id="product-colors-list">
                    @foreach($availableColors as $col)
                        <option value="{{ $col }}">{{ $col }}</option>
                    @endforeach
                </datalist>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 mb-6">
                    @forelse($product->images as $image)
                        <div class="relative group bg-white shadow-xs rounded-lg overflow-hidden border border-gray-200 flex flex-col transition hover:shadow-md">
                            <div class="relative h-36 w-full bg-gray-50 flex items-center justify-center overflow-hidden">
                                <img src="{{ $image->url }}" class="h-full w-full object-contain p-1.5" alt="Product Image">
                                
                                {{-- Actions Overlay --}}
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center space-x-2">
                                    @if(!$image->is_primary)
                                        <button type="button" 
                                                onclick="event.preventDefault(); submitImageAction('{{ route('admin.products.images.primary', [$product, $image]) }}', 'primary')"
                                                class="p-2 bg-white rounded-full hover:bg-gray-100 text-green-600 shadow-sm transition transform hover:scale-110" title="Make Primary">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        </button>
                                    @endif
                                    
                                    <button type="button" 
                                            onclick="event.preventDefault(); if(confirm('Delete this image?')) submitImageAction('{{ route('admin.products.images.destroy', [$product, $image]) }}', 'destroy')"
                                            class="p-2 bg-white rounded-full hover:bg-gray-100 text-red-600 shadow-sm transition transform hover:scale-110" title="Delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>

                                @if($image->is_primary)
                                    <span class="absolute top-2 right-2 bg-green-600 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow-sm uppercase tracking-wide">Primary</span>
                                @endif

                                @if($image->color)
                                    <span class="absolute top-2 left-2 bg-black/85 text-white text-[10px] font-semibold px-2 py-0.5 rounded shadow-sm uppercase tracking-wider">
                                        {{ $image->color }}
                                    </span>
                                @endif
                            </div>

                            {{-- Color Assignment Field --}}
                            <div class="p-2.5 bg-gray-50/70 border-t border-gray-100">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-500 mb-1">Color Variant</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        list="product-colors-list"
                                        name="existing_images[{{ $image->id }}][color]" 
                                        value="{{ old('existing_images.'.$image->id.'.color', $image->color) }}" 
                                        placeholder="All Colors / Default" 
                                        data-image-id="{{ $image->id }}"
                                        data-update-url="{{ route('admin.products.images.color', [$product, $image]) }}"
                                        class="existing-image-color-input block w-full text-xs border-gray-300 rounded px-2 py-1 shadow-xs focus:border-black focus:ring-black bg-white"
                                    >
                                    <span class="save-status-indicator hidden text-[10px] font-bold text-green-600 mt-1 block">✓ Saved</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400 col-span-full">No images uploaded for this product yet.</p>
                    @endforelse
                </div>
                
                <div class="border-t border-gray-200 pt-4">
                    <label class="block text-sm font-medium text-gray-700">Add New Images</label>
                    <input type="hidden" name="new_primary_image_index" id="new_primary_image_index" value="">
                    <input type="file" name="new_images[]" id="new-images" multiple accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200 mt-1">
                    <div id="new-image-preview" class="flex flex-wrap gap-4 mt-4 hidden"></div>
                    <p class="text-xs text-gray-500 mt-2">Upload multiple images. Click on a preview to set as Primary, and specify the color for each photo below its thumbnail.</p>
                </div>
            </div>

            <!-- Bulk Variant Generator -->
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-5 mb-6">
                <h4 class="text-md font-bold text-gray-900 mb-3">⚡ Bulk Add New Combinations</h4>
                <p class="text-xs text-gray-500 mb-4">Quickly append multiple sizes across multiple colors to this product. Separate values with commas (e.g., "7, 8, 9" and "Black, Brown").</p>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Sizes (Comma Separated)</label>
                        <input type="text" id="bulk_sizes" value="39, 40, 41, 42, 43, 44" placeholder="7, 8, 9, 10" class="mt-1 block w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-black focus:ring-black">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Colors (Comma Separated)</label>
                        <input type="text" id="bulk_colors" value="Black" placeholder="Black, Brown" class="mt-1 block w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-black focus:ring-black">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Default Stock</label>
                        <input type="number" id="bulk_stock" value="10" min="0" class="mt-1 block w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-black focus:ring-black">
                    </div>
                    <div>
                        <button type="button" onclick="generateBulkVariants()" class="w-full bg-gray-900 text-white px-4 py-2 text-sm rounded hover:bg-gray-700 transition">Add Rows</button>
                    </div>
                </div>
            </div>

            <!-- Variants Management -->
            <div class="bg-white shadow rounded-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Manage Variants</h3>
                    <button type="button" onclick="addVariant()" class="text-sm bg-gray-200 px-3 py-1 rounded hover:bg-gray-300">+ Add Single</button>
                </div>
                
                <div id="variants-container">
                    <div class="grid grid-cols-5 gap-4 mb-2">
                        <label class="text-xs font-semibold text-gray-500">Size</label>
                        <label class="text-xs font-semibold text-gray-500">Color</label>
                        <label class="text-xs font-semibold text-gray-500">Stock</label>
                        <label class="text-xs font-semibold text-gray-500">Price (Opt)</label>
                        <label class="text-xs font-semibold text-gray-500">Action</label>
                    </div>

                    @foreach($product->variants as $index => $variant)
                        <div class="variant-row grid grid-cols-5 gap-4 mb-2">
                            <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $variant->id }}">
                            <input type="text" name="variants[{{ $index }}][size]" value="{{ old('variants.'.$index.'.size', $variant->size) }}" placeholder="Size" class="text-sm border-gray-300 rounded-md">
                            <input type="text" name="variants[{{ $index }}][color]" value="{{ old('variants.'.$index.'.color', $variant->color) }}" placeholder="Color" class="text-sm border-gray-300 rounded-md">
                            <input type="number" name="variants[{{ $index }}][stock]" value="{{ old('variants.'.$index.'.stock', $variant->stock_quantity) }}" class="text-sm border-gray-300 rounded-md @error('variants.'.$index.'.stock') border-red-500 @enderror">
                            <input type="number" name="variants[{{ $index }}][price]" value="{{ old('variants.'.$index.'.price', $variant->price) }}" placeholder="Price" class="text-sm border-gray-300 rounded-md">
                            <button type="button" onclick="this.parentElement.remove()" class="text-red-500 text-sm flex items-center justify-center border border-red-200 rounded hover:bg-red-50">Remove</button>
                        </div>
                    @endforeach
                </div>
            </div>

            <script>
                let variantCount = {{ $product->variants->count() }};
                
                function addVariant(size = '', color = '', stock = 10) {
                    const container = document.getElementById('variants-container');
                    const newRow = document.createElement('div');
                    newRow.className = 'variant-row grid grid-cols-5 gap-4 mb-2';
                    newRow.innerHTML = `
                        <input type="text" name="variants[${variantCount}][size]" value="${size}" placeholder="Size" class="text-sm border-gray-300 rounded-md">
                        <input type="text" name="variants[${variantCount}][color]" value="${color}" placeholder="Color" class="text-sm border-gray-300 rounded-md">
                        <input type="number" name="variants[${variantCount}][stock]" value="${stock}" class="text-sm border-gray-300 rounded-md">
                        <input type="number" name="variants[${variantCount}][price]" placeholder="Price" class="text-sm border-gray-300 rounded-md">
                        <button type="button" onclick="this.parentElement.remove()" class="text-red-500 text-sm flex items-center justify-center border border-red-200 rounded hover:bg-red-50">Remove</button>
                    `;
                    container.appendChild(newRow);
                    variantCount++;
                }

                function generateBulkVariants() {
                    const sizeInput = document.getElementById('bulk_sizes').value;
                    const colorInput = document.getElementById('bulk_colors').value;
                    const stockInput = document.getElementById('bulk_stock').value || 10;
                    
                    const sizes = sizeInput.split(',').map(s => s.trim()).filter(s => s !== '');
                    const colors = colorInput.split(',').map(c => c.trim()).filter(c => c !== '');
                    
                    if (sizes.length === 0 && colors.length === 0) {
                        alert("Please enter sizes or colors to generate.");
                        return;
                    }
                    
                    if (colors.length === 0 && sizes.length > 0) {
                        sizes.forEach(sz => addVariant(sz, '', stockInput));
                        return;
                    }
                    if (sizes.length === 0 && colors.length > 0) {
                        colors.forEach(col => addVariant('', col, stockInput));
                        return;
                    }
                    
                    colors.forEach(col => {
                        sizes.forEach(sz => {
                            addVariant(sz, col, stockInput);
                        });
                    });
                }

                document.getElementById('new-images').addEventListener('change', function(e) {
                    const preview = document.getElementById('new-image-preview');
                    const primaryInput = document.getElementById('new_primary_image_index');
                    preview.innerHTML = '';
                    primaryInput.value = ''; // reset

                    if (this.files && this.files.length > 0) {
                        preview.classList.remove('hidden');
                    } else {
                        preview.classList.add('hidden');
                        return;
                    }

                    Array.from(this.files).forEach((file, index) => {
                        if (!/\.(jpe?g|png|gif|webp)$/i.test(file.name)) return;

                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const container = document.createElement('div');
                            container.className = 'flex flex-col bg-white border border-gray-200 rounded-md p-1.5 shadow-xs items-center';

                            const imgWrap = document.createElement('div');
                            imgWrap.className = 'relative cursor-pointer group rounded overflow-hidden h-24 w-24 border-2 border-transparent transition-all bg-gray-50';
                            imgWrap.dataset.index = index;

                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.className = 'h-full w-full object-contain';
                            imgWrap.appendChild(img);

                            const badge = document.createElement('div');
                            badge.className = 'new-primary-badge absolute bottom-0 left-0 right-0 bg-black bg-opacity-70 text-white text-[10px] uppercase font-bold text-center py-1';

                            if (index === 0 && primaryInput.value === '') {
                                primaryInput.value = index;
                                badge.innerText = 'Primary';
                                imgWrap.classList.add('border-black', 'shadow-md');
                            } else if (parseInt(primaryInput.value) === index) {
                                badge.innerText = 'Primary';
                                imgWrap.classList.add('border-black', 'shadow-md');
                            } else {
                                badge.innerText = 'Make Primary';
                                badge.classList.add('opacity-0', 'group-hover:opacity-100', 'transition-opacity');
                            }

                            imgWrap.appendChild(badge);

                            imgWrap.addEventListener('click', function() {
                                primaryInput.value = index;
                                // Reset all previews
                                Array.from(preview.querySelectorAll('.relative.cursor-pointer')).forEach(child => {
                                    child.classList.remove('border-black', 'shadow-md');
                                    child.classList.add('border-transparent');
                                    const childBadge = child.querySelector('.new-primary-badge');
                                    if (childBadge) {
                                        childBadge.innerText = 'Make Primary';
                                        childBadge.classList.add('opacity-0', 'group-hover:opacity-100', 'transition-opacity');
                                    }
                                });
                                // Highlight selected
                                this.classList.remove('border-transparent');
                                this.classList.add('border-black', 'shadow-md');
                                const currentBadge = this.querySelector('.new-primary-badge');
                                if (currentBadge) {
                                    currentBadge.innerText = 'Primary';
                                    currentBadge.classList.remove('opacity-0', 'group-hover:opacity-100', 'transition-opacity');
                                }
                            });

                            container.appendChild(imgWrap);

                            // Color selection input for this new image
                            const colorInput = document.createElement('input');
                            colorInput.type = 'text';
                            colorInput.setAttribute('list', 'product-colors-list');
                            colorInput.name = `new_images_color[${index}]`;
                            colorInput.placeholder = 'Color (Opt)';
                            colorInput.title = 'Specify color variant for this image';
                            colorInput.className = 'mt-1.5 block w-24 text-[11px] border border-gray-300 rounded px-1.5 py-0.5 text-center focus:border-black focus:ring-black bg-white shadow-2xs';
                            container.appendChild(colorInput);

                            preview.appendChild(container);
                        }
                        reader.readAsDataURL(file);
                    });
                });

                // Auto-save existing image colors via AJAX
                document.querySelectorAll('.existing-image-color-input').forEach(input => {
                    input.addEventListener('change', function() {
                        const url = this.dataset.updateUrl;
                        const val = this.value;
                        const container = this.closest('.relative');
                        const status = container ? container.querySelector('.save-status-indicator') : null;

                        fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ color: val })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (status) {
                                status.classList.remove('hidden');
                                setTimeout(() => status.classList.add('hidden'), 2000);
                            }
                        })
                        .catch(err => console.error('Color save error:', err));
                    });
                });
            </script>

            <div class="flex justify-end">
                <a href="{{ route('admin.products.index') }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded mr-2 hover:bg-gray-300">Cancel</a>
                <button type="submit" onclick="console.log('Update button clicked');" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">Update Product</button>
            </div>
        </form>

        {{-- Hidden Forms for Image Actions --}}
        <form id="primary-image-form" method="POST" class="hidden">
            @csrf
        </form>
        <form id="destroy-image-form" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <script>
            function submitImageAction(url, action) {
                const formId = action === 'primary' ? 'primary-image-form' : 'destroy-image-form';
                const form = document.getElementById(formId);
                form.action = url;
                form.submit();
            }
        </script>
    </div>
@endsection
