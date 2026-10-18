<?php

use App\Support\DlsName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bilingual content (title_en/description_en) plus stored English renderings
 * of the DLS names (…_en), so the search scope can match English terms in SQL.
 * The model's saving event keeps the …_en columns in sync on every save.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('title_en', 255)->nullable();
            $table->text('description_en')->nullable();
            $table->string('dls_district_en', 100)->nullable();
            $table->string('village_en', 150)->nullable();
            $table->string('basin_en', 150)->nullable();
            $table->string('neighborhood_en', 150)->nullable();
        });

        // Backfill the English DLS renderings for rows that already exist.
        DB::table('properties')->select(['id', 'dls_district', 'village', 'basin', 'neighborhood'])
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('properties')->where('id', $row->id)->update([
                        'dls_district_en' => DlsName::toEnglish((string) $row->dls_district) ?: null,
                        'village_en' => DlsName::toEnglish((string) $row->village) ?: null,
                        'basin_en' => DlsName::toEnglish((string) $row->basin) ?: null,
                        'neighborhood_en' => DlsName::toEnglish((string) $row->neighborhood) ?: null,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn([
                'title_en', 'description_en',
                'dls_district_en', 'village_en', 'basin_en', 'neighborhood_en',
            ]);
        });
    }
};
