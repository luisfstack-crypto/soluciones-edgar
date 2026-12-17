<?php

namespace Database\Seeders;

use App\Models\PricingTier;
use Illuminate\Database\Seeder;

class PricingTierSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['public', 'Público', 0, true, 0],
            ['reseller', 'Revendedor', 20, false, 1],
            ['wholesale', 'Mayorista', 35, false, 2],
        ] as [$key, $name, $discount, $default, $order]) {
            if ($default && PricingTier::where('is_default', true)->exists()) {
                continue;
            }

            PricingTier::firstOrCreate(['seed_key' => $key], [
                'name' => $name,
                'base_discount_pct' => $discount,
                'is_default' => $default,
                'sort_order' => $order,
            ]);
        }
    }
}
