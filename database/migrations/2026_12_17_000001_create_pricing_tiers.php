<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('seed_key')->nullable()->unique();
            $table->text('description')->nullable();
            $table->decimal('base_discount_pct', 5, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('pricing_tier_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('service_tier_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pricing_tier_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('price', 10, 2);
            $table->unique(['service_id', 'pricing_tier_id']);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('pricing_tier_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('This additive migration cannot be reversed.');
    }
};
