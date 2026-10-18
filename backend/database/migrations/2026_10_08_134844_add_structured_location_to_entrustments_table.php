<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('entrustments', function (Blueprint $table) {
            // Structured location replaces the free-text `location` input.
            // The column stays (nullable) so existing rows keep their data.
            $table->string('location')->nullable()->change();
            $table->foreignId('governorate_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('directorate_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entrustments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('directorate_id');
            $table->dropConstrainedForeignId('governorate_id');
            $table->string('location')->nullable(false)->change();
        });
    }
};
