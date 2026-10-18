<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('description');

            $table->decimal('price', 12, 2);
            $table->unsignedInteger('size'); // square metres
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();

            $table->foreignId('property_type_id')->constrained()->restrictOnDelete();

            $table->string('image')->nullable();
            $table->json('images')->nullable();

            // Jordan-specific administrative location
            $table->foreignId('governorate_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('directorate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('village', 150)->nullable();
            $table->string('basin', 150)->nullable();
            $table->string('neighborhood', 150)->nullable();
            $table->string('plot_number', 100)->nullable();

            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('views_count')->default(0);

            $table->timestamps();

            // Cover the public listing queries: browse/filter/sort on published rows.
            $table->index(['is_published', 'is_featured']);
            $table->index(['is_published', 'price']);
            $table->index(['is_published', 'size']);
            $table->index('property_type_id');
            $table->index('governorate_id');
            $table->index('directorate_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
