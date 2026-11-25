<?php

namespace Database\Factories;

use App\Models\CurrencyExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CurrencyExchangeRate>
 */
class CurrencyExchangeRateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'base_currency' => 'USD',
            'quote_currency' => 'IDR',
            'rate' => 18000,
        ];
    }
}
