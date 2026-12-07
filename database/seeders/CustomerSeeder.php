<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('CustomerSeeder only runs in the local environment.');

            return;
        }

        Customer::factory()->count(3)->create(['password' => Str::random(40)]);
    }
}
