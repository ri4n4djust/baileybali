<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'BT-'.fake()->unique()->numerify('##########'),
            'product_type' => 'daytrip',
            'product_id' => 1,
            'product_name' => fake()->words(3, true),
            'service_date' => fake()->dateTimeBetween('+1 day', '+3 months')->format('Y-m-d'),
            'participants' => 2,
            'quantity' => 2,
            'unit_price' => 100000,
            'total_amount' => 200000,
            'deposit_amount' => 60000,
            'payment_option' => 'deposit',
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => fake()->phoneNumber(),
        ];
    }
}
