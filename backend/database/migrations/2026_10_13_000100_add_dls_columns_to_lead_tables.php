<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Public lead forms move onto the DLS cadastral cascade
 * (governorate → district → village → basin), matching the listings filter
 * and the admin property form. Names are derived server-side from these codes
 * (see App\Support\DlsCascade); only the codes and the resolved names live
 * here. plot_number belongs to an offer (entrustment) only — a buyer looking
 * for land does not know the parcel yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entrustments', function (Blueprint $table) {
            $table->string('dls_district', 100)->nullable();
            $table->string('village', 150)->nullable();
            $table->unsignedInteger('village_code')->nullable();
            $table->string('basin', 150)->nullable();
            $table->unsignedInteger('basin_number')->nullable();
            $table->string('plot_number', 20)->nullable();
        });

        Schema::table('property_requests', function (Blueprint $table) {
            $table->string('dls_district', 100)->nullable();
            $table->string('village', 150)->nullable();
            $table->unsignedInteger('village_code')->nullable();
            $table->string('basin', 150)->nullable();
            $table->unsignedInteger('basin_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('entrustments', function (Blueprint $table) {
            $table->dropColumn(['dls_district', 'village', 'village_code', 'basin', 'basin_number', 'plot_number']);
        });

        Schema::table('property_requests', function (Blueprint $table) {
            $table->dropColumn(['dls_district', 'village', 'village_code', 'basin', 'basin_number']);
        });
    }
};
