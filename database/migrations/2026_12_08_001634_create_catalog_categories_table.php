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
        Schema::create('catalog_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 100)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('catalog_category_tour_activity', function (Blueprint $table) {
            $table->foreignId('catalog_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tour_activity_id')->constrained()->cascadeOnDelete();
            $table->primary(['catalog_category_id', 'tour_activity_id']);
        });

        Schema::create('catalog_category_daytrip', function (Blueprint $table) {
            $table->foreignId('catalog_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daytrip_id')->constrained()->cascadeOnDelete();
            $table->primary(['catalog_category_id', 'daytrip_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_category_daytrip');
        Schema::dropIfExists('catalog_category_tour_activity');
        Schema::dropIfExists('catalog_categories');
    }
};
