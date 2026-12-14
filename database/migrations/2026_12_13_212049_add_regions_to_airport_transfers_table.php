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
        Schema::table('airport_transfers', function (Blueprint $table) {
            $table->foreignId('origin_region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->foreignId('destination_region_id')->nullable()->constrained('regions')->nullOnDelete();
        });

        DB::table('airport_transfers')->orderBy('id')->each(function (object $transfer): void {
            $updates = [];
            foreach (['origin' => 'origin_region_id', 'destination_area' => 'destination_region_id'] as $nameColumn => $regionColumn) {
                $regionId = DB::table('regions')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($transfer->{$nameColumn}))])
                    ->value('id');
                if ($regionId !== null) {
                    $updates[$regionColumn] = $regionId;
                }
            }
            if ($updates !== []) {
                DB::table('airport_transfers')->where('id', $transfer->id)->update($updates);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('airport_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('origin_region_id');
            $table->dropConstrainedForeignId('destination_region_id');
        });
    }
};
