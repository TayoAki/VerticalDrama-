<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Option;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Option>
 */
final class OptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vote_id' => Vote::factory(),
            'position' => 1,
            'label' => fake()->sentence(4),
        ];
    }
}
