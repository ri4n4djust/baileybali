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
        Schema::table('guide_articles', function (Blueprint $table) {
            $table->json('gallery')->nullable();
        });

        DB::table('guide_articles')
            ->select(['id', 'thumbnail'])
            ->whereNotNull('thumbnail')
            ->where('thumbnail', '!=', '')
            ->orderBy('id')
            ->chunkById(100, function ($articles): void {
                foreach ($articles as $article) {
                    DB::table('guide_articles')
                        ->where('id', $article->id)
                        ->update(['gallery' => json_encode([$article->thumbnail], JSON_THROW_ON_ERROR)]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guide_articles', function (Blueprint $table) {
            $table->dropColumn('gallery');
        });
    }
};
