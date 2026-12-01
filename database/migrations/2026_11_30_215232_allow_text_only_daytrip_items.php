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
        Schema::table('daytrip_items', function (Blueprint $table) {
            $table->string('itemable_type')->nullable()->change();
            $table->unsignedBigInteger('itemable_id')->nullable()->change();
            $table->string('title')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('daytrip_items')->whereNull('itemable_type')->orWhereNull('itemable_id')->orWhereNotNull('title')->exists()) {
            throw new RuntimeException('Cannot roll back text-only itinerary items or custom titles without losing data.');
        }

        Schema::table('daytrip_items', function (Blueprint $table) {
            $table->dropColumn('title');
            $table->string('itemable_type')->nullable(false)->change();
            $table->unsignedBigInteger('itemable_id')->nullable(false)->change();
        });
    }
};
