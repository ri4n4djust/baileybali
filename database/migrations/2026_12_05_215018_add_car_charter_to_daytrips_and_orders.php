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
        Schema::table('daytrips', function (Blueprint $table): void {
            $table->boolean('car_charter_enabled')->default(false);
            $table->json('car_charter_rates')->nullable();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('booking_option', 24)->nullable();
            $table->decimal('unit_price', 12, 2)->unsigned()->nullable()->change();
            $table->decimal('total_amount', 12, 2)->unsigned()->nullable()->change();
            $table->decimal('deposit_amount', 12, 2)->unsigned()->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('orders')->whereNull('total_amount')->orWhereNull('unit_price')->orWhereNull('deposit_amount')->exists()) {
            throw new RuntimeException('Cannot roll back while orders have prices awaiting confirmation.');
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('booking_option');
            $table->decimal('unit_price', 12, 2)->unsigned()->nullable(false)->change();
            $table->decimal('total_amount', 12, 2)->unsigned()->nullable(false)->change();
            $table->decimal('deposit_amount', 12, 2)->unsigned()->nullable(false)->change();
        });

        Schema::table('daytrips', function (Blueprint $table): void {
            $table->dropColumn(['car_charter_enabled', 'car_charter_rates']);
        });
    }
};
