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
        Schema::table('airport_transfers', function (Blueprint $table): void {
            $table->decimal('origin_latitude', 10, 7)->nullable()->after('origin_place_id');
            $table->decimal('origin_longitude', 10, 7)->nullable()->after('origin_latitude');
            $table->decimal('destination_latitude', 10, 7)->nullable()->after('destination_place_id');
            $table->decimal('destination_longitude', 10, 7)->nullable()->after('destination_latitude');
            $table->unsignedBigInteger('one_way_price')->default(0)->after('price');
            $table->unsignedBigInteger('return_price')->default(0)->after('one_way_price');
        });

        DB::table('airport_transfers')->update([
            'one_way_price' => DB::raw('price'),
            'return_price' => DB::raw('price'),
        ]);

        Schema::table('airport_transfers', function (Blueprint $table): void {
            $table->dropColumn('price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('airport_transfers', function (Blueprint $table) {
            $table->unsignedBigInteger('price')->default(0);
        });

        DB::table('airport_transfers')->update([
            'price' => DB::raw('one_way_price'),
        ]);

        Schema::table('airport_transfers', function (Blueprint $table): void {
            $table->dropColumn([
                'origin_latitude',
                'origin_longitude',
                'destination_latitude',
                'destination_longitude',
                'one_way_price',
                'return_price',
            ]);
        });
    }
};
