<?php

namespace Database\Factories;

use App\Models\AirportTransfer;
use App\Models\TransferAreaRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransferAreaRate>
 */
class TransferAreaRateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
            'origin_area' => 'Ngurah Rai Airport',
            'destination_area' => fake()->city(),
            'one_way_price' => 350000,
            'return_price' => 550000,
            'is_active' => true,
        ];
    }
}
