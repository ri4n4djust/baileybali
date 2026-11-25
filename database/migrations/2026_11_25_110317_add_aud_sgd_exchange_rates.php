<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('currency_exchange_rates', function (Blueprint $table): void {
            $table->decimal('rate', 12, 6)->unsigned()->change();
        });

        DB::table('currency_exchange_rates')->insert([
            [
                'base_currency' => 'USD',
                'quote_currency' => 'AUD',
                'rate' => 1.5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'base_currency' => 'USD',
                'quote_currency' => 'SGD',
                'rate' => 1.3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('currency_exchange_rates')
            ->where('base_currency', 'USD')
            ->whereIn('quote_currency', ['AUD', 'SGD'])
            ->delete();

        Schema::table('currency_exchange_rates', function (Blueprint $table): void {
            $table->unsignedInteger('rate')->change();
        });
    }
};
