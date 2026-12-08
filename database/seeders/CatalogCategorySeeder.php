<?php

namespace Database\Seeders;

use App\Models\CatalogCategory;
use Illuminate\Database\Seeder;

class CatalogCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Adventure', 'Culture'] as $name) {
            CatalogCategory::query()->firstOrCreate(
                ['slug' => strtolower($name)],
                ['name' => $name],
            );
        }
    }
}
