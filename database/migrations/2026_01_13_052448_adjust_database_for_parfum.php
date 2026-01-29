<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // 1. Sesuaikan Tabel Products
        Schema::table('products', function (Blueprint $table) {
            // Tambah kolom CODE (A1, A2) dari Excel
            $table->string('product_code')->nullable()->after('product_id');
            
            // Ubah kolom wajib jadi boleh kosong (karena di Excel ga ada Brand/Kategori)
            $table->string('id_brand')->nullable()->change();
            $table->string('id_category')->nullable()->change();
        });

        // 2. Sesuaikan Tabel Transaction
        Schema::table('transaction', function (Blueprint $table) {
            // Ubah kolom wajib jadi boleh kosong
            $table->string('id_brand')->nullable()->change();
            $table->string('id_category')->nullable()->change();
            
            // Pastikan kolom qty bisa menerima angka (sudah int, aman untuk ml)
            // Pastikan kolom total bisa desimal (sudah decimal, aman)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
