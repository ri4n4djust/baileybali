<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airport_transfers', function (Blueprint $table) {
            $table->string('destination_place_id')->nullable()->after('destination_area');
        });
    }

    public function down(): void
    {
        Schema::table('airport_transfers', function (Blueprint $table) {
            $table->dropColumn('destination_place_id');
        });
    }
};
