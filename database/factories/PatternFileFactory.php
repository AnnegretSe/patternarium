<?php

namespace Database\Factories;

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Database rows only; no file is written. Use PatternFiles::store() in tests that need the file.
 *
 * @extends Factory<PatternFile>
 */
class PatternFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->word().'.pdf';

        return [
            'pattern_id' => Pattern::factory(),
            'storage_path' => fn (array $attributes) => $attributes['pattern_id'].'/files/'.$name,
            'original_name' => $name,
            'content_type' => ContentType::Instructions,
            'paper_format' => PaperFormat::A4,
            'has_layers' => false,
            'size_bytes' => fake()->numberBetween(1_000, 5_000_000),
            'checksum_sha256' => hash('sha256', fake()->uuid()),
            'guessed' => false,
        ];
    }
}
