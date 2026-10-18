<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove the residential and site-directorate columns from the lead tables.
 *
 * Ordering matters: this runs AFTER 2026_10_13_000100 (which adds the DLS
 * columns) and after the code switch that stopped reading and writing these
 * columns, so no live code references them. A dropped column reappearing in a
 * model's $fillable would make every insert 500.
 *
 * DESTRUCTIVE: the house counts and the old directorate link cannot be
 * reconstructed from the app. Archive live rows before running in production.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entrustments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('directorate_id');
            $table->dropColumn(['bedrooms', 'bathrooms']);
        });

        Schema::table('property_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('directorate_id');
            $table->dropColumn(['bedrooms', 'bathrooms']);
        });
    }

    public function down(): void
    {
        Schema::table('entrustments', function (Blueprint $table) {
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->foreignId('directorate_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('property_requests', function (Blueprint $table) {
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->foreignId('directorate_id')->nullable()->constrained()->nullOnDelete();
        });
    }
};
