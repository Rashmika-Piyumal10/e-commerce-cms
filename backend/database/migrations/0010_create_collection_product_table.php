<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_product', function (Blueprint $table) {
            $table->uuid('collection_id');
            $table->uuid('product_id');
            $table->uuid('store_id');
            $table->integer('position')->default(0);

            $table->primary(['collection_id', 'product_id']);
            $table->index('product_id');
            $table->index('store_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_product');
    }
};
