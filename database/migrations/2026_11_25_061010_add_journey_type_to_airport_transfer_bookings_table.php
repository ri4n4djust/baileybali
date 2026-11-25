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
            $table->string('journey_type', 16)->default('one_way')->after('transfer_type');
            $table->date('return_date')->nullable()->after('service_date');
            $table->time('return_time')->nullable()->after('service_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('airport_transfer_bookings', function (Blueprint $table) {
            $table->dropColumn([
                'journey_type',
                'return_date',
                'return_time',
            ]);
        });
    }
};
