<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Models\Cut;
use App\Models\Episode;
use App\Models\Series;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An Episode that dropped yesterday and has no Cuts unless a state adds them.
 *
 * @extends Factory<Episode>
 */
final class EpisodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'series_id' => Series::factory(),
            'number' => fake()->unique()->numberBetween(1, 999),
            'title' => fake()->sentence(3),
            'cliffhanger_at_seconds' => 55,
            'drops_at' => now()->subDay(),
        ];
    }

    /**
     * Dropped, with a ready Anime Cut: watchable once its Series is Live.
     */
    public function watchable(): static
    {
        return $this->withCut(CutKind::Anime, CutStatus::Ready);
    }

    public function withCut(CutKind $kind, CutStatus $status): static
    {
        return $this->has(Cut::factory()->state(['kind' => $kind, 'status' => $status]));
    }
}
