<?php

declare(strict_types=1);

namespace App\Models;

use App\Integrations\RevenueCat\Environment;
use Carbon\CarbonImmutable;
use Database\Factories\PlusEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One RevenueCat webhook event, as it was delivered. The log behind the
 * Partner revenue report: `paywall_series_id` is the Series whose paywall
 * sold the subscription.
 *
 * @property int $id
 * @property string $event_id
 * @property string $type
 * @property string|null $viewer_id
 * @property string|null $product_id
 * @property string|null $price_in_usd
 * @property int|null $paywall_series_id
 * @property Environment|null $environment
 * @property CarbonImmutable $occurred_at
 * @property array<string, mixed> $payload
 */
#[Fillable(['event_id', 'type', 'viewer_id', 'product_id', 'price_in_usd', 'paywall_series_id', 'environment', 'occurred_at', 'payload'])]
class PlusEvent extends Model
{
    /** @use HasFactory<PlusEventFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price_in_usd' => 'decimal:4',
            'environment' => Environment::class,
            'occurred_at' => 'immutable_datetime',
            'payload' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Viewer, $this>
     */
    public function viewer(): BelongsTo
    {
        return $this->belongsTo(Viewer::class);
    }

    /**
     * @return BelongsTo<Series, $this>
     */
    public function paywallSeries(): BelongsTo
    {
        return $this->belongsTo(Series::class, 'paywall_series_id');
    }
}
