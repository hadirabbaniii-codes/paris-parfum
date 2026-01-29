@extends('layouts.master')

@section('content')

{{-- Style ini opsional, hanya untuk memastikan container iframe bersih --}}
<style>
    .dashboard-container {
        position: relative;
        width: 100%;
        height: 85vh; /* Menggunakan 85% tinggi layar agar pas */
        overflow: hidden;
    }
    
    .dashboard-iframe {
        width: 100%;
        height: 100%;
        border: none;
    }
</style>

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

<h1 class="font-medium text-2xl mb-4">Dashboard</h1>

{{-- Container pembungkus agar rapi --}}
<div class="dashboard-container">
    <iframe 
        class="dashboard-iframe"
        src="https://analytics.zoho.com/open-view/3207849000000020161"
        allowtransparency="true">
    </iframe>
</div>

@endsection