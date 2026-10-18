<?php

namespace Database\Factories;

use App\Models\Directorate;
use App\Models\Governorate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Directorate>
 */
class DirectorateFactory extends Factory
{
    protected $model = Directorate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nameAr = fake()->unique()->city();

        return [
            'governorate_id' => Governorate::factory(),
            'name_ar' => $nameAr,
            'name_en' => Str::slug($nameAr),
        ];
    }
}
