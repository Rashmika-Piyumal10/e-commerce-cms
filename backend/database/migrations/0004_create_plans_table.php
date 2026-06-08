<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('stripe_price_id')->nullable();
            $table->integer('monthly_price_cents')->default(0);
            $table->string('currency', 3)->default('LKR');
            $table->integer('product_limit')->default(50);
            $table->integer('ai_credits')->default(100);
            $table->boolean('custom_domain_allowed')->default(false);
            $table->json('features')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
