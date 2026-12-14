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
        Schema::table('tour_activities', function (Blueprint $table) {
            $table->dropForeign(['destination_id']);
        });

        Schema::table('tour_activities', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable()->change();
            $table->foreign('destination_id')->references('id')->on('destinations')->nullOnDelete();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
        });

        DB::table('tour_activities')->update([
            'region_id' => DB::table('destinations')
                ->select('region_id')
                ->whereColumn('destinations.id', 'tour_activities.destination_id'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('tour_activities')->whereNull('destination_id')->exists()) {
            throw new RuntimeException('Cannot roll back activity regions while activities have no destination.');
        }

        Schema::table('tour_activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('region_id');
            $table->dropForeign(['destination_id']);
        });

        Schema::table('tour_activities', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable(false)->change();
            $table->foreign('destination_id')->references('id')->on('destinations')->cascadeOnDelete();
        });
    }
};
