<?php

namespace Database\Factories;

use App\Models\PropertyRequest;
use App\Models\PropertyType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyRequest>
 */
class PropertyRequestFactory extends Factory
{
    protected $model = PropertyRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $minPrice = fake()->numberBetween(50_000, 500_000);
        $minSize = fake()->numberBetween(200, 1_000);

        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->optional()->numerify('07########'),
            'property_type_id' => PropertyType::factory(),
            'location' => fake()->city(),
            'min_price' => $minPrice,
            'max_price' => $minPrice * 2,
            'min_size' => $minSize,
            'max_size' => $minSize * 3,
            'message' => fake()->paragraph(),
        ];
    }
}
