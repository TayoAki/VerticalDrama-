<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Episode;
use App\Models\Option;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An open Vote with two Options and no closing time.
 *
 * @extends Factory<Vote>
 */
final class VoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'episode_id' => Episode::factory(),
            'question' => 'What happens next?',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Vote $vote) {
            if ($vote->options()->doesntExist()) {
                $vote->options()->createMany([
                    ['position' => 1, 'label' => '“'.fake()->sentence(4).'”'],
                    ['position' => 2, 'label' => fake()->sentence(5)],
                ]);
            }
        });
    }

    public function withOptions(string $first, string $second): static
    {
        return $this->has(Option::factory()->count(2)->sequence(
            ['position' => 1, 'label' => $first],
            ['position' => 2, 'label' => $second],
        ));
    }

    /**
     * Closed by Staff, with the Option at `$winnerPosition` (1 or 2) as the winner.
     */
    public function closed(int $winnerPosition = 1): static
    {
        return $this->state(['closed_at' => now()->subHour()])
            ->afterCreating(function (Vote $vote) use ($winnerPosition) {
                $vote->forceFill(['winning_option_id' => $vote->options()->where('position', $winnerPosition)->value('id')])->save();
            });
    }
}
