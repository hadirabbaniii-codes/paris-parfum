@extends('layouts.sidebar')

@section('content')

@if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200'
                },
                text: '{{ session('error') }}'
            });
        });
    </script>
@endif

<div class="" style="margin: 50px">
    <div class=" w-full h-full p-6 bg-transparent">
        <form action="{{ route('kasir.transaction.store') }}" method="POST">
        @csrf
        
        {{-- HEADER --}}
        <div class="flex justify-between">
            <h1 class="text-2xl font-semibold">Add New Transaction</h1>
            <div>
                <a href="{{ route('kasir.transaction.index') }}" class="border-2 px-3 py-2 text-sm rounded-2xl">Cancel</a>
                <button type="submit" class="bg-[#eb2929] px-3 py-2 text-white text-sm rounded-2xl hover:bg-red-600">Save</button>
            </div>
        </div>

        {{-- FORM BODY --}}
        <div class="mt-10 border-2 p-6 rounded-lg w-full bg-[#f9f9f9] shadow-2xl border-none">
            
            {{-- 1. PRODUCT UTAMA --}}
            <div class="flex justify-center">
                <div class="w-full">
                    <label for="product_id" class="text-sm font-semibold">Main Product</label>
                    <select name="product_id" id="product_id" class="bg-gray-300 h-10 px-4 w-full border-none rounded-md mb-4" required>
                        <option value="" disabled selected>Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->product_id }}" data-price="{{ $product->unit_price }}">
                                {{ $product->product_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- 2. OPSI MIX PARFUM (CHECKBOX) --}}
            <div class="mb-4 flex items-center">
                <input type="checkbox" id="is_mix" name="is_mix" value="1" class="w-4 h-4 text-red-600 border-gray-300 rounded focus:ring-red-500 mr-2">
                <label for="is_mix" class="text-sm font-semibold cursor-pointer">Mix 2 Parfum? (50:50)</label>
            </div>

            {{-- 3. PRODUCT KEDUA (HIDDEN DEFAULT) --}}
            <div class="flex justify-center hidden" id="second_product_container">
                <div class="w-full">
                    <label for="product_id_2" class="text-sm font-semibold text-red-600">Second Product (Mix)</label>
                    <select name="product_id_2" id="product_id_2" class="bg-gray-300 h-10 px-4 w-full border-none rounded-md mb-4">
                        <option value="" disabled selected>Select Second Product</option>
                        @foreach($products as $product)
                            {{-- TAMBAHKAN data-price DI SINI JUGA --}}
                            <option value="{{ $product->product_id }}" data-price="{{ $product->unit_price }}">
                                {{ $product->product_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- 4. QUANTITY --}}
            <label for="qty" class="text-sm font-semibold">Quantity (ml)</label>
            <input type="number" name="qty" id="qty" class="bg-gray-300 h-10 px-4 w-full border-none rounded-md mb-4" placeholder="e.g 30" required>

            {{-- 5. UNIT PRICE (READONLY) --}}
            <label for="unit_price" class="text-sm font-semibold">Unit Price</label>
            <input type="text" name="unit_price" id="unit_price" class="bg-gray-300 h-10 px-4 w-full border-none rounded-md mb-4" readonly>

            {{-- 6. OPSI BOTOL SPRAY (CHECKBOX) --}}
            <div class="mb-4 flex items-center p-3 bg-gray-200 rounded-md">
                <input type="checkbox" id="has_spray" name="has_spray" value="1" class="w-4 h-4 text-red-600 border-gray-300 rounded focus:ring-red-500 mr-2">
                <label for="has_spray" class="text-sm font-semibold cursor-pointer">
                    Tambah Botol Spray (+ Rp 5.000)
                </label>
            </div>

            {{-- 7. TOTAL --}}
            <label for="total" class="text-sm font-semibold">Total Price</label>
            <input type="text" name="total" id="total" class="bg-gray-300 h-10 px-4 w-full border-none rounded-md mb-4 font-bold text-lg" readonly>
        </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const productSelect = document.getElementById('product_id');
    const secondProductSelect = document.getElementById('product_id_2'); // Selector Produk 2
    const unitPriceInput = document.getElementById('unit_price');
    const qtyInput = document.getElementById('qty');
    const totalInput = document.getElementById('total');
    
    const mixCheckbox = document.getElementById('is_mix');
    const secondProductContainer = document.getElementById('second_product_container');
    const sprayCheckbox = document.getElementById('has_spray');

    // 1. Tampilkan/Sembunyikan Dropdown Mix
    mixCheckbox.addEventListener('change', function() {
        if(this.checked) {
            secondProductContainer.classList.remove('hidden');
            secondProductSelect.required = true; 
        } else {
            secondProductContainer.classList.add('hidden');
            secondProductSelect.required = false;
            secondProductSelect.value = ""; 
        }
        updatePrice(); // Hitung ulang harga saat checkbox berubah
    });

    // 2. Event Listener Perubahan Harga
    productSelect.addEventListener('change', updatePrice);
    secondProductSelect.addEventListener('change', updatePrice);
    
    // 3. Event Listener Kalkulasi Total
    qtyInput.addEventListener('input', calculateTotal);
    sprayCheckbox.addEventListener('change', calculateTotal);

    // FUNGSI BARU: UPDATE HARGA (RATA-RATA)
    function updatePrice() {
        // Ambil harga produk 1
        const option1 = productSelect.options[productSelect.selectedIndex];
        let price1 = parseFloat(option1?.getAttribute('data-price')) || 0;

        // Ambil harga produk 2 (Jika ada)
        let finalUnitPrice = price1;

        if (mixCheckbox.checked) {
            const option2 = secondProductSelect.options[secondProductSelect.selectedIndex];
            let price2 = parseFloat(option2?.getAttribute('data-price')) || 0;

            // Jika produk 2 sudah dipilih, hitung RATA-RATA
            if (price2 > 0) {
                finalUnitPrice = (price1 + price2) / 2;
            }
        }

        unitPriceInput.value = finalUnitPrice;
        calculateTotal(); // Hitung total lagi karena harga berubah
    }

    function calculateTotal() {
        const quantity = parseFloat(qtyInput.value) || 0;
        const unitPrice = parseFloat(unitPriceInput.value) || 0;
        
        let total = quantity * unitPrice;

        if (sprayCheckbox.checked) {
            total += 5000;
        }

        totalInput.value = total.toFixed(2);
    }
});
</script>
@endsection