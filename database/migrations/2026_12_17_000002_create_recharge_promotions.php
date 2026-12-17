<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recharge_promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('bonus_type', ['percentage', 'fixed']);
            $table->decimal('bonus_value', 10, 2);
            $table->decimal('min_amount', 10, 2);
            $table->foreignId('pricing_tier_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('max_uses_per_user')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('recharge_promotion_id')->nullable()->constrained()->nullOnDelete();
            $table->index(['user_id', 'recharge_promotion_id', 'type']);
        });

        if (DB::getDriverName() === 'pgsql') {
            // PostgreSQL represents Laravel enums as check constraints.
            // Widen the allowed values while retaining all existing movement types.
            DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_promotion_check CHECK (type IN ('deposit', 'purchase', 'refund', 'bono_promocion'))");
            DB::statement('ALTER TABLE transactions DROP CONSTRAINT transactions_type_check');
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('This additive migration cannot be reversed.');
    }
};
