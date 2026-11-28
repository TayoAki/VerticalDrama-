<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Trust\ReportReason;
use App\Domain\Trust\ReportStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Viewer's report on an Episode, waiting in Staff's queue until they
 * resolve or dismiss it.
 *
 * @property int $id
 * @property string|null $viewer_id
 * @property int $episode_id
 * @property ReportReason $reason
 * @property string|null $details
 * @property ReportStatus $status
 * @property int|null $resolved_by
 * @property CarbonImmutable|null $resolved_at
 * @property CarbonImmutable $created_at
 * @property-read Episode $episode
 * @property-read Viewer|null $viewer
 * @property-read User|null $resolver
 */
#[Fillable(['reason', 'details'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'open',
    ];

    protected function casts(): array
    {
        return [
            'reason' => ReportReason::class,
            'status' => ReportStatus::class,
            'resolved_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Episode, $this>
     */
    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }

    /**
     * The Viewer who reported it, even once they have deleted their account.
     *
     * @return BelongsTo<Viewer, $this>
     */
    public function viewer(): BelongsTo
    {
        return $this->belongsTo(Viewer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->status === ReportStatus::Open;
    }
}
