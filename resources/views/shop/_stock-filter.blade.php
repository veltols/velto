<div class="mb-8">
    <h3 class="text-xs font-bold uppercase tracking-widest text-gray-900 border-b border-gray-100 pb-3 mb-4">Availability</h3>
    <div class="relative">
        <select name="stock" onchange="this.form.submit()" class="w-full appearance-none bg-transparent border border-gray-200 rounded-sm text-sm px-4 py-3 focus:border-black focus:ring-0 cursor-pointer">
            <option value="" {{ request('stock') ? '' : 'selected' }}>All</option>
            <option value="in" {{ request('stock') == 'in' ? 'selected' : '' }}>In stock</option>
            <option value="out" {{ request('stock') == 'out' ? 'selected' : '' }}>Out of stock</option>
        </select>
        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-700"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg></div>
    </div>
</div>
