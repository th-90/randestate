<?php

namespace Database\Factories;

use App\Models\DlsLocation;
use App\Models\Governorate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DlsLocation>
 */
class DlsLocationFactory extends Factory
{
    protected $model = DlsLocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'governorate_id' => Governorate::factory(),
            'dls_governorate' => 'محافظة '.fake()->word(),
            'district' => 'اراضي '.fake()->word(),
            'village' => fake()->word(),
            'village_code' => fake()->numberBetween(1000, 9999),
            'basin' => fake()->word(),
            'basin_number' => fake()->numberBetween(1, 99),
            'neighborhood' => fake()->word(),
            'neighborhood_number' => fake()->numberBetween(1, 9),
        ];
    }
}
