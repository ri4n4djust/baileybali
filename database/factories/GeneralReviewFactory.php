<?php

namespace Database\Factories;

use App\Models\GeneralReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GeneralReview>
 */
class GeneralReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->sentence(),
        ];
    }
}
