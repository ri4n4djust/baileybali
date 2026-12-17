<?php

namespace Database\Seeders;

use App\Models\GeneralReview;
use Illuminate\Database\Seeder;
use RuntimeException;

class GeneralReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Sample reviews may only be seeded in local or testing environments.');
        }

        GeneralReview::factory()->create([
            'name' => 'Sample Reviewer',
            'comment' => 'Sample review for development.',
        ]);
    }
}
