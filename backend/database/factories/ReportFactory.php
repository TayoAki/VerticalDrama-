<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Trust\ReportReason;
use App\Models\Episode;
use App\Models\Report;
use App\Models\Viewer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An open report from a new Viewer.
 *
 * @extends Factory<Report>
 */
final class ReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'viewer_id' => Viewer::factory(),
            'episode_id' => Episode::factory(),
            'reason' => fake()->randomElement(ReportReason::cases()),
            'details' => fake()->optional()->sentence(),
        ];
    }
}
