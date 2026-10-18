<?php

namespace Database\Factories;

use App\Models\Directorate;
use App\Models\Governorate;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->realText(60),
            'description' => fake()->paragraphs(3, true),
            'price' => fake()->numberBetween(10_000, 5_000_000),
            'size' => fake()->numberBetween(100, 20_000),
            'bedrooms' => fake()->optional()->numberBetween(1, 8),
            'bathrooms' => fake()->optional()->numberBetween(1, 6),
            'property_type_id' => PropertyType::factory(),
            'image' => null,
            'images' => [],
            'governorate_id' => Governorate::factory(),
            'directorate_id' => null,
            'village' => fake()->optional()->city(),
            'basin' => fake()->optional()->citySuffix(),
            'neighborhood' => fake()->optional()->citySuffix(),
            'plot_number' => fake()->optional()->numerify('##/##'),
            'is_featured' => false,
            'is_published' => true,
            'views_count' => 0,
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => ['is_featured' => true]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }

    public function inGovernorate(Governorate $governorate): static
    {
        return $this->state(fn (array $attributes): array => [
            'governorate_id' => $governorate->id,
            'directorate_id' => Directorate::factory()->for($governorate),
        ]);
    }
}
