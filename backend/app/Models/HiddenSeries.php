<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Series one Viewer removed from Continue watching. It stays hidden until
 * the Viewer reports progress in it after `hidden_at`.
 *
 * @property int $id
 * @property string $viewer_id
 * @property int $series_id
 * @property CarbonImmutable $hidden_at
 */
#[Table('hidden_series')]
class HiddenSeries extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'hidden_at' => 'immutable_datetime',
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
