<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Drop Foreign Keys & Columns in 'products'
        Schema::table('products', function (Blueprint $table) {
            // Check if column exists before dropping foreign key/column to prevent errors
            if (Schema::hasColumn('products', 'id_brand')) {
                // We use array syntax which automatically assumes the index name
                // usually 'products_id_brand_foreign'
                $table->dropForeign(['id_brand']);
                $table->dropColumn('id_brand');
            }
            if (Schema::hasColumn('products', 'id_category')) {
                $table->dropForeign(['id_category']);
                $table->dropColumn('id_category');
            }
        });

        // 2. Drop Foreign Keys & Columns in 'transaction'
        Schema::table('transaction', function (Blueprint $table) {
            if (Schema::hasColumn('transaction', 'id_brand')) {
                $table->dropForeign(['id_brand']);
                $table->dropColumn('id_brand');
            }
            if (Schema::hasColumn('transaction', 'id_category')) {
                $table->dropForeign(['id_category']);
                $table->dropColumn('id_category');
            }
        });

        // 3. Drop Foreign Keys & Columns in 'receiving_notes' (Fix for foreign key constraint fail)
        Schema::table('receiving_notes', function (Blueprint $table) {
            if (Schema::hasColumn('receiving_notes', 'id_brand')) {
                // Check if foreign key exists is harder, but dropForeign array syntax is safe if we know the column exists
                // typically receiving_notes_id_brand_foreign
                $table->dropForeign(['id_brand']);
                $table->dropColumn('id_brand');
            }
            if (Schema::hasColumn('receiving_notes', 'id_category')) {
                $table->dropForeign(['id_category']);
                $table->dropColumn('id_category');
            }
        });

        // 3. Drop Tables
        Schema::dropIfExists('brand'); // Table name is 'brand' (singular) based on migration
        Schema::dropIfExists('categories'); // Table name is 'categories' (plural) based on migration
        Schema::dropIfExists('warehouses'); // Table name is 'warehouses' based on migration
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We can attempt to recreate them, but since we deleted the files/models, 
        // strictly speaking we might not need full restoration logic here for this specific cleanup task,
        // but for good practice, we can leave empty or add basic structure.
        // For this context, users want to DELETE, so we won't clutter with complex down logic.
    }
};
