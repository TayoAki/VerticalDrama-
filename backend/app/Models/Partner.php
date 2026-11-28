<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PartnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An outside fan-fiction page that makes the Episodes of a Series under a
 * revenue split: it earns its revenue share of the Plus revenue its Series'
 * paywalls bring in (see `App\Domain\Partners\RevenueReport`).
 *
 * @property int $id
 * @property string $name
 * @property string|null $handle
 * @property string $revenue_share_percent a percentage to the hundredth, such as "12.50"
 */
#[Fillable(['name', 'handle', 'revenue_share_percent'])]
class Partner extends Model
{
    /** @use HasFactory<PartnerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'revenue_share_percent' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Series, $this>
     */
    public function series(): HasMany
    {
        return $this->hasMany(Series::class);
    }

    /** The revenue share in hundredths of a percent: 12.50% is 1250. */
    public function revenueShareBasisPoints(): int
    {
        return (int) str_replace('.', '', $this->revenue_share_percent);
    }

    /** The revenue share as Staff typed it, such as "12.5%" or "50%". */
    public function revenueShareLabel(): string
    {
        return rtrim(rtrim($this->revenue_share_percent, '0'), '.').'%';
    }
}
