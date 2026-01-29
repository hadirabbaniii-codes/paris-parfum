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
            $table->boolean('has_spray')->default(false); // Penanda pakai botol spray
            $table->boolean('is_mix')->default(false);    // Penanda parfum mix
        });
    }

    public function down()
    {
        Schema::table('transaction', function (Blueprint $table) {
            $table->dropColumn(['has_spray', 'is_mix']);
        });
    }
};
