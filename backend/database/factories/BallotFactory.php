<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ballot;
use App\Models\Option;
use App\Models\Viewer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A Ballot from a new Viewer. Pass the Option it picks with `for($option)`.
 *
 * @extends Factory<Ballot>
 */
final class BallotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'viewer_id' => Viewer::factory(),
            'option_id' => Option::factory(),
            'vote_id' => fn (array $attributes) => Option::query()->whereKey($attributes['option_id'])->value('vote_id'),
        ];
    }
}
