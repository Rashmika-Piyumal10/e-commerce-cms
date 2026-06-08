<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('custom_domain')->nullable()->unique();
            $table->string('plan_code')->default('free');
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable()->index();
            $table->json('settings')->nullable();
            $table->boolean('active')->default(true);
            $table->string('currency', 3)->default('LKR');
            $table->string('country', 2)->default('LK');
            $table->string('timezone')->default('Asia/Colombo');
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
