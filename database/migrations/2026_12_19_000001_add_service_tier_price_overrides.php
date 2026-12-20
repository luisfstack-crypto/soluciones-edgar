<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_tier_prices', function (Blueprint $table) {
            $table->string('override_type')->default('fixed_price');
            $table->decimal('override_value', 10, 2)->nullable();
        });

        DB::table('service_tier_prices')->whereNull('override_value')->update([
            'override_type' => 'fixed_price',
            'override_value' => DB::raw('price'),
        ]);
    }

    public function down(): void
    {
        throw new \RuntimeException('This additive migration cannot be reversed.');
    }
};
