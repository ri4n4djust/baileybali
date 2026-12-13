<?php

namespace Database\Factories;

use App\Models\GuideArticle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GuideArticle>
 */
class GuideArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = $this->faker->unique()->words(4, true);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => $this->faker->paragraph(),
            'body' => '<p>'.$this->faker->paragraphs(3, true).'</p>',
            'is_published' => false,
            'published_at' => null,
        ];
    }
}
