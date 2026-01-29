@extends('layouts.sidebar')

@section('content')

{{-- ALERT SWEETALERT --}}
@if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Success',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200'
                },
                text: '{{ session('success') }}'
            });
        });
    </script>
@endif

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

<div>
    <div class="flex flex-col md:flex-row justify-between mt-6 items-end gap-4">
        
        <div class="flex flex-col gap-2">
            <h1 class="mt-4 text-black font-medium text-xl drop-shadow-lg">Transaction List</h1>
            <a href="{{ route('transaction.create') }}" class="w-fit bg-red-600 text-white px-4 py-2 rounded-lg drop-shadow-lg hover:bg-red-700 transition text-sm font-medium">
                + Add Transaction
            </a>
        </div>
        
        <div class="flex flex-wrap justify-end gap-2 w-full md:w-auto mt-4 md:mt-0">
            <form action="{{ url()->current() }}" method="GET" class="flex flex-wrap gap-2 items-center justify-end w-full">
                
                <input type="date" name="filter_date" value="{{ request('filter_date') }}" 
                       class="h-10 px-3 border rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-red-500">
                
                <select name="filter_month" class="h-10 px-3 border rounded-md text-sm bg-white focus:outline-none focus:ring-1 focus:ring-red-500">
                    <option value="">- Bulan -</option>
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" {{ request('filter_month') == $m ? 'selected' : '' }}>
                            {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                        </option>
                    @endforeach
                </select>

                <select name="filter_year" class="h-10 px-3 border rounded-md text-sm bg-white focus:outline-none focus:ring-1 focus:ring-red-500">
                    <option value="">- Tahun -</option>
                    @for($y = date('Y'); $y >= 2024; $y--)
                        <option value="{{ $y }}" {{ request('filter_year') == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>

                <button type="submit" class="h-10 px-4 bg-[#272626] text-white rounded-md hover:bg-black transition text-sm">
                    Filter
                </button>
                
                <a href="{{ url()->current() }}" class="h-10 px-4 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 flex items-center justify-center text-sm">
                    Reset
                </a>

                <input type="text" name="search" value="{{ request('search') }}" class="h-10 px-4 w-40 md:w-60 border rounded-md text-sm" placeholder="Search...">
            </form>
        </div>
    </div>

    <div class="overflow-x-auto bg-white rounded-lg shadow-lg mt-4">
        <table class="min-w-full leading-normal text-center">
            <thead>
                <tr class="bg-[#272626] text-white">
                    <th class="px-5 py-3 border-b border-gray-200 text-center text-xs font-semibold tracking-wider">Date</th>
                    <th class="px-5 py-3 border-b border-gray-200 text-center text-xs font-semibold tracking-wider">Transaction Number</th>
                    <th class="px-5 py-3 border-b border-gray-200 text-center text-xs font-semibold tracking-wider">Product Name</th>
                    <th class="px-5 py-3 border-b border-gray-200 text-center text-xs font-semibold tracking-wider">Quantity</th>
                    <th class="px-5 py-3 border-b border-gray-200 text-center text-xs font-semibold tracking-wider">Unit Price</th>
                    <th class="px-5 py-3 border-b border-gray-200 text-center text-xs font-semibold tracking-wider">Total</th>
                    <th class="px-5 py-3 border-b border-gray-200 text-center text-xs font-semibold tracking-wider">Tools</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                @forelse ($transactions as $transaction)
                <tr class="hover:bg-gray-100 border-b border-gray-200">
                    <td class="px-5 py-3 text-sm">
                        {{ \Carbon\Carbon::parse($transaction->created_at)->format('d-m-Y') }}
                    </td>
                    <td class="px-5 py-3 text-sm font-bold text-red-600">
                        {{ $transaction->transaction_number }}
                    </td>
                    <td class="px-5 py-3 text-sm">
                        {{ $transaction->product_name }}
                    </td>
                    <td class="px-5 py-3 text-sm">
                        {{ $transaction->qty }}
                    </td>
                    <td class="px-5 py-3 text-sm">
                        Rp {{ number_format($transaction->unit_price, 0, ',', '.') }}
                    </td>
                    <td class="px-5 py-3 text-sm font-bold">
                        Rp {{ number_format($transaction->total, 0, ',', '.') }}
                    </td>
                    <td class="px-5 py-3 text-sm">
                        <a href="{{ route('invoice.download', ['transaction_number' => $transaction->transaction_number]) }}" class="text-red-500 hover:text-red-700 text-lg" title="Download Invoice">
                            <i class="fa-solid fa-file-pdf"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-5 text-center text-sm text-gray-500">
                        Data tidak ditemukan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex justify-end mt-4 pb-10">
        <nav aria-label="Page navigation">
            <ul class="inline-flex space-x-2">
                
                {{-- Tombol Previous --}}
                @if ($transactions->onFirstPage())
                    <li><span class="px-3 py-1 bg-gray-200 text-gray-400 rounded-lg cursor-not-allowed"><i class="fa-solid fa-chevron-left"></i></span></li>
                @else
                    <li><a href="{{ $transactions->previousPageUrl() }}" class="px-3 py-1 bg-gray-200 hover:bg-red-500 hover:text-white rounded-lg transition"><i class="fa-solid fa-chevron-left"></i></a></li>
                @endif

                {{-- Logic Smart Pagination (...) --}}
                @php
                    $start = max(1, $transactions->currentPage() - 2);
                    $end = min($transactions->lastPage(), $transactions->currentPage() + 2);
                @endphp

                @if($start > 1)
                    <li><a href="{{ $transactions->url(1) }}" class="px-3 py-1 bg-gray-200 hover:bg-red-500 hover:text-white rounded-lg transition">1</a></li>
                    @if($start > 2)
                        <li><span class="px-3 py-1">...</span></li>
                    @endif
                @endif

                @foreach ($transactions->getUrlRange($start, $end) as $page => $url)
                    @if ($page == $transactions->currentPage())
                        <li><span class="px-3 py-1 bg-red-600 text-white rounded-lg shadow-md">{{ $page }}</span></li>
                    @else
                        <li><a href="{{ $url }}" class="px-3 py-1 bg-gray-200 hover:bg-red-500 hover:text-white rounded-lg transition">{{ $page }}</a></li>
                    @endif
                @endforeach

                @if($end < $transactions->lastPage())
                    @if($end < $transactions->lastPage() - 1)
                        <li><span class="px-3 py-1">...</span></li>
                    @endif
                    <li><a href="{{ $transactions->url($transactions->lastPage()) }}" class="px-3 py-1 bg-gray-200 hover:bg-red-500 hover:text-white rounded-lg transition">{{ $transactions->lastPage() }}</a></li>
                @endif

                {{-- Tombol Next --}}
                @if ($transactions->hasMorePages())
                    <li><a href="{{ $transactions->nextPageUrl() }}" class="px-3 py-1 bg-gray-200 hover:bg-red-500 hover:text-white rounded-lg transition"><i class="fa-solid fa-chevron-right"></i></a></li>
                @else
                    <li><span class="px-3 py-1 bg-gray-200 text-gray-400 rounded-lg cursor-not-allowed"><i class="fa-solid fa-chevron-right"></i></span></li>
                @endif
            </ul>
        </nav>
    </div>

</div>

{{-- Hapus Script JS Currency dan Search manual karena sudah dihandle Controller & PHP --}}
{{-- jQuery masih boleh kalau sidebar butuh, tapi search.js sebaiknya dibuang --}}
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

@endsection