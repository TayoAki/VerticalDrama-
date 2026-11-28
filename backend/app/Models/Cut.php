<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use Carbon\CarbonImmutable;
use Database\Factories\CutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One rendered version of an Episode (Anime or Real), pointing at one Bunny
 * Stream video.
 *
 * @property int $id
 * @property int $episode_id
 * @property CutKind $kind
 * @property string $bunny_video_id
 * @property CutStatus $status
 * @property int|null $duration_seconds
 * @property CarbonImmutable|null $status_changed_at
 * @property-read Episode $episode
 */
#[Fillable(['kind', 'bunny_video_id', 'status', 'duration_seconds', 'status_changed_at'])]
class Cut extends Model
{
    /** @use HasFactory<CutFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'processing',
    ];

    protected function casts(): array
    {
        return [
            'kind' => CutKind::class,
            'status' => CutStatus::class,
            'duration_seconds' => 'integer',
            'status_changed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Episode, $this>
     */
    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }

    public function isReady(): bool
    {
        return $this->status === CutStatus::Ready;
    }
}
