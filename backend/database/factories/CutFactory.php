<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Models\Cut;
use App\Models\Episode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cut>
 */
final class CutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'episode_id' => Episode::factory(),
            'kind' => CutKind::Anime,
            'bunny_video_id' => fake()->uuid(),
            'status' => CutStatus::Ready,
        ];
    }
}
