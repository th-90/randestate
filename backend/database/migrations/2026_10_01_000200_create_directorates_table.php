<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directorates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('governorate_id')->constrained()->cascadeOnDelete();
            $table->string('name_ar', 100);
            $table->string('name_en', 100)->nullable();
            $table->timestamps();

            $table->index(['governorate_id', 'name_ar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directorates');
    }
};
