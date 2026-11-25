<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transfer_area_rates', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_type', 32);
            $table->string('origin_area');
            $table->string('destination_area');
            $table->unsignedBigInteger('one_way_price');
            $table->unsignedBigInteger('return_price');
            $table->boolean('is_active')->default(true);
            $table->unique(
                ['transfer_type', 'origin_area', 'destination_area'],
                'transfer_area_rates_route_unique',
            );
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfer_area_rates');
    }
};
