<?php

namespace Database\Factories;

use App\Models\Pattern;
use App\Models\PatternImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Database rows only; no image file is written.
 *
 * @extends Factory<PatternImage>
 */
class PatternImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->word().'.jpg';

        return [
            'pattern_id' => Pattern::factory(),
            'storage_path' => fn (array $attributes) => $attributes['pattern_id'].'/images/'.$name,
            'original_name' => $name,
        ];
    }
}
