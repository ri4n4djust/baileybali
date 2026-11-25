<?php

namespace Database\Seeders;

use App\Models\CurrencyExchangeRate;
use Illuminate\Database\Seeder;

class CurrencyExchangeRateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CurrencyExchangeRate::query()->firstOrCreate(
            CurrencyExchangeRate::USD_TO_IDR,
            ['rate' => 18000],
        );
    }
}
