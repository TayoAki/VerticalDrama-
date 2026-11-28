<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Integrations\RevenueCat\Environment;
use App\Integrations\RevenueCat\EventType;
use App\Models\PlusEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A RevenueCat webhook event as `RecordPlusEvent` logs it: by default a
 * production INITIAL_PURCHASE of Plus at $8.99, sold by no Series' paywall.
 * Attribute it with `for($series, 'paywallSeries')`.
 *
 * @extends Factory<PlusEvent>
 */
final class PlusEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => (string) Str::uuid(),
            'type' => EventType::InitialPurchase->value,
            'product_id' => 'headcanon_plus_weekly',
            'price_in_usd' => '8.99',
            'environment' => Environment::Production,
            'occurred_at' => now(),
            'payload' => [],
        ];
    }

    /** A purchase in Apple's or Google's sandbox (TestFlight, App Review), which earns nothing. */
    public function sandbox(): static
    {
        return $this->state(['environment' => Environment::Sandbox]);
    }
}
