@extends('layouts.admin')

@section('header', 'New Ad')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center space-x-2 text-sm text-gray-500">
            <a href="{{ route('admin.ads.index') }}" class="hover:text-black">Ads</a>
            <span>/</span>
            <span class="text-gray-900 font-medium">New</span>
        </div>
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-900">Add an advertisement</h3>
                <p class="text-sm text-gray-500 mt-1">Shows a banner on your website that links to another website, for example Yolkar.com.</p>
            </div>
            <form action="{{ route('admin.ads.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
                @include('admin.ads._form')
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ route('admin.ads.index') }}" class="text-sm font-medium text-gray-600 hover:text-black">Cancel</a>
                    <button type="submit" class="rounded-md bg-black px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-gray-800">Save ad</button>
                </div>
            </form>
        </div>
    </div>
@endsection
