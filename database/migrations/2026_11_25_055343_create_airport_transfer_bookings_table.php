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
        Schema::create('airport_transfer_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();
            $table->foreignId('airport_transfer_id')
                ->nullable()
                ->constrained('airport_transfers')
                ->nullOnDelete();
            $table->string('transfer_name');
            $table->string('transfer_type', 32);
            $table->string('origin');
            $table->string('destination');
            $table->string('vehicle_type');
            $table->date('service_date');
            $table->time('service_time');
            $table->unsignedTinyInteger('passengers');
            $table->unsignedBigInteger('unit_price');
            $table->string('flight_number', 40)->nullable();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 40);
            $table->text('customer_note')->nullable();
            $table->string('status', 24)->default('pending');
            $table->text('admin_note')->nullable();
            $table->index(['status', 'created_at']);
            $table->index(['transfer_type', 'service_date']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('airport_transfer_bookings');
    }
};
