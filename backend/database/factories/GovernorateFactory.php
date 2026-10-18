<?php

namespace Database\Factories;

use App\Models\Governorate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Governorate>
 */
class GovernorateFactory extends Factory
{
    protected $model = Governorate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nameAr = fake()->unique()->city();

        return [
            'name_ar' => $nameAr,
            'name_en' => Str::slug($nameAr),
        ];
    }
}
