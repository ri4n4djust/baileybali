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
        Schema::table('airport_transfers', function (Blueprint $table) {
            $table->string('transfer_type')->default('airport_pickup')->after('slug');
            $table->foreignId('origin_hotel_id')
                ->nullable()
                ->constrained('hotels')
                ->nullOnDelete();
            $table->foreignId('destination_hotel_id')
                ->nullable()
                ->constrained('hotels')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('airport_transfers', function (Blueprint $table) {
            $table->dropForeign(['origin_hotel_id']);
            $table->dropForeign(['destination_hotel_id']);
            $table->dropColumn([
                'transfer_type',
                'origin_hotel_id',
                'destination_hotel_id',
            ]);
        });
    }
};
