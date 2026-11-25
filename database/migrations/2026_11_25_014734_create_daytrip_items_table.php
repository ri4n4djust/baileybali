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
        Schema::create('daytrip_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daytrip_id')->constrained()->cascadeOnDelete();
            $table->morphs('itemable');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('time')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['daytrip_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daytrip_items');
    }
};
