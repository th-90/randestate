<?php

namespace Database\Factories;

use App\Models\Entrustment;
use App\Models\PropertyType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Entrustment>
 */
class EntrustmentFactory extends Factory
{
    protected $model = Entrustment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->optional()->numerify('07########'),
            'property_type_id' => PropertyType::factory(),
            'location' => fake()->city(),
            'size' => fake()->optional()->numberBetween(100, 5_000),
            'description' => fake()->paragraph(),
            'service_type' => fake()->randomElement(['rent', 'sell']),
        ];
    }
}
