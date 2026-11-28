<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Viewer;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Viewer>
 */
final class ViewerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'install_id' => fake()->uuid(),
        ];
    }

    /**
     * A Viewer whose Plus runs until the given time.
     */
    public function plusUntil(CarbonInterface $expiresAt, bool $willRenew = true): static
    {
        return $this->state([
            'plus_expires_at' => $expiresAt,
            'plus_product_id' => 'headcanon_plus_weekly',
            'plus_will_renew' => $willRenew,
        ]);
    }

    public function signedInWithApple(): static
    {
        return $this->state([
            'apple_sub' => fake()->unique()->numerify('000###.#####'),
            'email' => fake()->safeEmail(),
        ]);
    }
}
