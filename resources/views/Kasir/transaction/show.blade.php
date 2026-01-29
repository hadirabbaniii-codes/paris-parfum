@extends('layouts.sidebar')

@section('content')

{{-- Script Penting Midtrans --}}
<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>

<div class="flex justify-center mt-10">
    <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-lg border border-gray-100">
        
        <div class="text-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Detail Pembayaran</h2>
            <p class="text-gray-500 mt-2">Selesaikan pembayaran untuk memproses pesanan.</p>
        </div>
        
        <div class="space-y-4 border-t border-b py-4">
            <div class="flex justify-between">
                <span class="text-gray-600">No Transaksi</span>
                <span class="font-bold">{{ $transaction->transaction_number }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">Produk</span>
                <span class="font-bold text-right w-1/2">{{ $transaction->product_name }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">Qty / Spray</span>
                <span class="font-bold">
                    {{ $transaction->qty }}ml 
                    @if($transaction->has_spray) <span class="text-red-500">(+Spray)</span> @endif
                </span>
            </div>
            <div class="flex justify-between items-center pt-2">
                <span class="text-lg font-bold text-gray-800">Total Tagihan</span>
                <span class="text-2xl font-extrabold text-red-600">
                    Rp {{ number_format($transaction->total, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="mt-8">
            @if($transaction->payment_status == 'pending')
                <button id="pay-button" class="w-full bg-blue-600 text-white font-bold py-4 rounded-xl hover:bg-blue-700 transition shadow-lg transform hover:-translate-y-1">
                    BAYAR SEKARANG 
                </button>
            @else
                <div class="w-full bg-green-100 text-green-800 font-bold py-4 rounded-xl text-center border border-green-200">
                    ✅ PEMBAYARAN BERHASIL
                </div>
                <a href="{{ route('kasir.transaction.index') }}" class="block text-center mt-4 text-gray-500 hover:text-black">
                    Kembali ke Menu Utama
                </a>
            @endif
        </div>

    </div>
</div>

<script type="text/javascript">
    var payButton = document.getElementById('pay-button');
    if (payButton) {
        payButton.addEventListener('click', function () {
            // Memanggil Popup Midtrans dengan Token dari Database
            window.snap.pay('{{ $transaction->snap_token }}', {
                onSuccess: function(result){
                    alert("Pembayaran Berhasil!");
                    // Redirect ke halaman index setelah sukses
                    window.location.href = "{{ route('kasir.transaction.index') }}";
                },
                onPending: function(result){
                    alert("Menunggu Pembayaran!");
                },
                onError: function(result){
                    alert("Pembayaran Gagal!");
                },
                onClose: function(){
                    alert('Anda menutup popup tanpa menyelesaikan pembayaran');
                }
            });
        });
    }
</script>

@endsection