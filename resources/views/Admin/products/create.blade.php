@extends('layouts.master')

@section('content')
<div class="mt-10">
    <div class=" w-full h-full p-6 bg-transparent">
        <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
        <div class="flex justify-between">
                <h1 class="text-2xl font-semibold">Add New Product</h1>
                <div class="flex justify-between space-x-1">
                    <a href="{{ route ('admin.products.index')}}" class="border-2  px-3 py-2  text-sm rounded-2xl">Cancel</a>                
                    <button type="submit" class="bg-[#eb2929] px-3 py-2 text-white text-sm rounded-2xl hover:bg-red-600">Save</button>
                </div>
        </div>
                <label for="product_name" class="text-sm font-semibold">Product Name</label>
                <input type="text" name="product_name" id="product_name" class="bg-gray-300 h-10 mb-4 px-4 w-full border-none rounded-md " placeholder="Product Name" required>
                <label for="unit_price" class="text-sm font-semibold">Unit Price</label>
                <input type="text" name="unit_price" id="unit_price" class="bg-gray-300 mb-4 h-10 px-4 w-full border-none rounded-md " placeholder="Unit Price" required>
                <label for="stock" class="text-sm font-semibold">Stock</label>
                <input type="number" name="stock" id="stock" class="bg-gray-300 h-10 px-4 mb-4 w-full border-none rounded-md " placeholder="Stock" required>
                <label for="desc_product" class="text-sm font-semibold">Description</label>
                <textarea type="text" name="desc_product" id="desc_product" class="bg-gray-300 mb-4 h-40 px-4 w-full border-none rounded-md  resize-none" placeholder="Description Product" required></textarea>
            </div>
        </form>
    </div>
</div>
<script src="{{ asset('js/previewImage.js') }}"></script>
@endsection