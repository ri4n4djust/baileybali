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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('product_type', 32);
            $table->unsignedBigInteger('product_id');
            $table->string('product_name');
            $table->date('service_date');
            $table->unsignedTinyInteger('participants');
            $table->unsignedTinyInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('deposit_amount');
            $table->string('payment_option', 24);
            $table->string('order_status', 24)->default('pending');
            $table->string('payment_status', 24)->default('unpaid');
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 40);
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->index(['order_status', 'created_at']);
            $table->index(['product_type', 'product_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
