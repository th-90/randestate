<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cadastral identity a listing picks up from the DLS registry
 * (see PropertyForm::resolveDls). Names stay in the existing
 * village/basin/neighborhood columns; these hold the DLS codes
 * that disambiguate same-named places across districts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('dls_district', 100)->nullable();
            $table->unsignedInteger('village_code')->nullable();
            $table->unsignedInteger('basin_number')->nullable();
            $table->unsignedInteger('neighborhood_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['dls_district', 'village_code', 'basin_number', 'neighborhood_number']);
        });
    }
};
