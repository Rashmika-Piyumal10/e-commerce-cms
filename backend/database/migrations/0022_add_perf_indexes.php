<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['store_id', 'placed_at'], 'orders_store_placed_idx');
        });
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->index(['store_id', 'kind'], 'ai_generations_store_kind_idx');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->index(['store_id', 'status', 'created_at'], 'products_store_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropIndex('orders_store_placed_idx'));
        Schema::table('ai_generations', fn (Blueprint $t) => $t->dropIndex('ai_generations_store_kind_idx'));
        Schema::table('products', fn (Blueprint $t) => $t->dropIndex('products_store_status_created_idx'));
    }
};
