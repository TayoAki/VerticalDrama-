<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogue\SeriesStatus;
use App\Domain\Catalogue\Trope;
use App\Models\Series;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A Coming soon Series unless a state says otherwise.
 *
 * @extends Factory<Series>
 */
final class SeriesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(3, true));

        return [
            'slug' => Str::slug($title),
            'title' => $title,
            'world' => fake()->randomElement(['Harry Potter', 'Supernatural', 'Sherlock Holmes']),
            'trope' => fake()->randomElement(Trope::cases()),
            'synopsis' => fake()->sentence(),
            'status' => SeriesStatus::ComingSoon,
            'free_episode_count' => 7,
        ];
    }

    /**
     * A published Series: Staff confirmed every character is 18 or older and
     * disclosed its AI-generated content.
     */
    public function live(): static
    {
        return $this->state(fn () => [
            'status' => SeriesStatus::Live,
            'adult_characters_confirmed_at' => now(),
            'ai_generated_disclosed_at' => now(),
        ]);
    }

    public function comingSoon(): static
    {
        return $this->state(['status' => SeriesStatus::ComingSoon]);
    }
}
