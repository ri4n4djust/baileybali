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
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('destinations', function (Blueprint $table) {
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
        });

        DB::table('destinations')->whereNotNull('region')->orderBy('id')->each(function (object $destination): void {
            $name = trim($destination->region);
            if ($name === '') {
                return;
            }

            $region = DB::table('regions')->where('name', $name)->first();
            $regionId = $region?->id ?? DB::table('regions')->insertGetId([
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('destinations')->where('id', $destination->id)->update(['region_id' => $regionId]);
        });

        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn('region');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->string('region')->nullable();
        });

        DB::table('destinations')->whereNotNull('region_id')->orderBy('id')->each(function (object $destination): void {
            $name = DB::table('regions')->where('id', $destination->region_id)->value('name');
            DB::table('destinations')->where('id', $destination->id)->update(['region' => $name]);
        });

        Schema::table('destinations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('region_id');
        });

        Schema::dropIfExists('regions');
    }
};
