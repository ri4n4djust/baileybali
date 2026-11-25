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
        Schema::table('airport_transfer_bookings', function (Blueprint $table) {
            $table->foreignId('transfer_area_rate_id')
                ->nullable()
                ->after('airport_transfer_id')
                ->constrained('transfer_area_rates')
                ->nullOnDelete();
            $table->string('origin_area')->nullable()->after('origin');
            $table->string('destination_area')->nullable()->after('destination');
            $table->string('origin_place_id')->nullable()->after('origin_area');
            $table->decimal('origin_latitude', 10, 7)->nullable()->after('origin_place_id');
            $table->decimal('origin_longitude', 10, 7)->nullable()->after('origin_latitude');
            $table->string('destination_place_id')->nullable()->after('destination_area');
            $table->decimal('destination_latitude', 10, 7)->nullable()->after('destination_place_id');
            $table->decimal('destination_longitude', 10, 7)->nullable()->after('destination_latitude');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('airport_transfer_bookings', function (Blueprint $table) {
            $table->dropForeign(['transfer_area_rate_id']);
            $table->dropColumn([
                'transfer_area_rate_id',
                'origin_area',
                'destination_area',
                'origin_place_id',
                'origin_latitude',
                'origin_longitude',
                'destination_place_id',
                'destination_latitude',
                'destination_longitude',
            ]);
        });
    }
};
