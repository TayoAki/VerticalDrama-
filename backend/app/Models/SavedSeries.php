<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Series in one Viewer's My List.
 *
 * @property int $id
 * @property string $viewer_id
 * @property int $series_id
 * @property CarbonImmutable $created_at when the Viewer saved it
 */
#[Table('saved_series')]
class SavedSeries extends Model
{
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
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
    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }
}
