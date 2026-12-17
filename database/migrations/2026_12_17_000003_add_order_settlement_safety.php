<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable()->unique();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('refund_order_id')->nullable()->unique();
        });

        Schema::create('batch_order_settlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('service_id');
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending');
            $table->unsignedBigInteger('order_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('This additive migration cannot be reversed.');
    }
};
