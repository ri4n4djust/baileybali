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
        Schema::create('airport_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // Contoh: Bandara Ngurah Rai (DPS) ke Canggu
            $table->string('slug')->unique();
            $table->string('origin'); // Bandara Ngurah Rai (DPS)
            $table->string('destination_area'); // Canggu / Seminyak / Ubud
            $table->string('vehicle_type'); // Avanza, Innova Reborn, Toyota Hiace
            $table->unsignedTinyInteger('max_passengers')->default(4);
            $table->unsignedTinyInteger('max_luggage')->default(2);
            $table->unsignedBigInteger('price');
            $table->text('description')->nullable();
            $table->string('thumbnail')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('airport_transfers');
    }
};
