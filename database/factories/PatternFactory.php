<?php

namespace Database\Factories;

use App\Enums\Craft;
use App\Models\Pattern;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pattern>
 */
class PatternFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'craft' => fake()->randomElement(Craft::cases()),
            'title' => ucfirst(fake()->words(2, true)),
        ];
    }
}
