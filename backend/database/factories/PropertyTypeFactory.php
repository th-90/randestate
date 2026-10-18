<?php

namespace Database\Factories;

use App\Models\PropertyType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyType>
 */
class PropertyTypeFactory extends Factory
{
    protected $model = PropertyType::class;

    /**
     * `name_ar` is unique in the schema, so the default must draw from faker's
     * unique pool rather than a fixed list. Use the `residential()` state for a
     * realistic label, and seed database/seeders for the real catalogue.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name_ar' => fake()->unique()->word(),
            'name_en' => fake()->unique()->slug(2),
            'is_active' => true,
        ];
    }

    public function residential(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name_ar' => 'أرض سكنية',
            'name_en' => 'residential',
        ]);
    }

    public function commercial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name_ar' => 'أرض تجارية',
            'name_en' => 'commercial',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
