<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EpisodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One numbered instalment of a Series, ending on a Cliffhanger. It has up to
 * two Cuts (Anime and Real).
 *
 * @property int $id
 * @property int $series_id
 * @property int $number
 * @property string $title
 * @property int $cliffhanger_at_seconds
 * @property CarbonImmutable $drops_at
 * @property CarbonImmutable|null $taken_down_at
 * @property-read Series $series
 * @property-read Collection<int, Cut> $cuts
 */
#[Fillable(['number', 'title', 'cliffhanger_at_seconds', 'drops_at', 'taken_down_at'])]
class Episode extends Model
{
    /** @use HasFactory<EpisodeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'cliffhanger_at_seconds' => 'integer',
            'drops_at' => 'immutable_datetime',
            'taken_down_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Series, $this>
     */
    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    /**
     * @return HasMany<Cut, $this>
     */
    public function cuts(): HasMany
    {
        return $this->hasMany(Cut::class)->chaperone();
    }
}
