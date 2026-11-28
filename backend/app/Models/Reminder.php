<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Viewer's request to be notified when a Coming soon Series goes Live. It is
 * deleted once that push has gone out.
 *
 * @property int $id
 * @property string $viewer_id
 * @property int $series_id
 * @property-read Viewer $viewer
 * @property-read Series $series
 */
#[Fillable(['viewer_id', 'series_id'])]
class Reminder extends Model
{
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
