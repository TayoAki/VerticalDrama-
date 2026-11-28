<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Where one Viewer last stopped in one Episode. The latest row in a Series is
 * the Viewer's Resume point there.
 *
 * @property int $id
 * @property string $viewer_id
 * @property int $episode_id
 * @property int $position_seconds
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable $updated_at
 * @property-read Episode $episode
 */
#[Table('watch_progress')]
class WatchProgress extends Model
{
    protected function casts(): array
    {
        return [
            'position_seconds' => 'integer',
            'completed_at' => 'immutable_datetime',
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
     * @return BelongsTo<Episode, $this>
     */
    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /** Where playback picks up: the saved position, or the start once the Episode was watched to the end. */
    public function resumeAtSeconds(): int
    {
        return $this->isCompleted() ? 0 : $this->position_seconds;
    }
}
