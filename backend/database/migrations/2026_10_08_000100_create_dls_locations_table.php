<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DLS (Department of Land and Survey) cadastral registry, imported from
 * tablecodingvillages.xlsx — one row per basin/quarter table entry.
 * Static reference data, so no timestamps.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dls_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('governorate_id')->constrained()->restrictOnDelete();
            $table->string('dls_governorate', 100); // raw label, e.g. 'محافظة العاصمة'
            $table->string('district', 100);        // DLS cadastral district, e.g. 'اراضي عمان'
            $table->string('village', 150);
            $table->unsignedInteger('village_code');
            $table->string('basin', 150);           // حوض
            $table->unsignedInteger('basin_number');
            $table->string('neighborhood', 150);    // جدول/حي
            $table->unsignedInteger('neighborhood_number');

            // Covers the admin form's cascade/search queries.
            $table->index(['governorate_id', 'district', 'village']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dls_locations');
    }
};
