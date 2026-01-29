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
        Schema::table('transaction', function (Blueprint $table) {
            // Menyimpan Status: pending, success, failure
            $table->string('payment_status')->default('pending')->after('total'); 
            
            // Menyimpan Token dari Midtrans agar Popup bisa muncul
            $table->string('snap_token')->nullable()->after('payment_status'); 
            
            // Menyimpan Tipe Pembayaran: gopay, qris, bank_transfer
            $table->string('payment_type')->nullable()->after('snap_token'); 
        });
    }

    public function down()
    {
        Schema::table('transaction', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'snap_token', 'payment_type']);
        });
    }
};
