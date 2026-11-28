<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Votes\VoteStatus;
use Carbon\CarbonImmutable;
use Database\Factories\VoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The "what happens next" question on an Episode. It has exactly two Options
 * and is open until Staff close it or its `closes_at` passes.
 *
 * @property int $id
 * @property int $episode_id
 * @property string $question
 * @property CarbonImmutable|null $closes_at
 * @property CarbonImmutable|null $closed_at
 * @property int|null $winning_option_id
 * @property int|null $resolved_by_episode_id
 * @property CarbonImmutable|null $voters_notified_at when its voters were told "Your ending dropped"
 * @property-read Episode $episode
 * @property-read Collection<int, Option> $options
 * @property-read Option|null $winningOption
 * @property-read Episode|null $resolvedByEpisode
 */
#[Fillable(['question', 'closes_at', 'resolved_by_episode_id'])]
class Vote extends Model
{
    /** @use HasFactory<VoteFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'closes_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'voters_notified_at' => 'immutable_datetime',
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
     * The two Options, in the order Viewers see them.
     *
     * @return HasMany<Option, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('position')->chaperone();
    }

    /**
     * @return HasMany<Ballot, $this>
     */
    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    /**
     * @return BelongsTo<Episode, $this>
     */
    public function resolvedByEpisode(): BelongsTo
    {
        return $this->belongsTo(Episode::class, 'resolved_by_episode_id');
    }

    /**
     * Closed once Staff close it or its `closes_at` has passed.
     */
    public function status(): VoteStatus
    {
        $closed = $this->closed_at !== null || ($this->closes_at !== null && ! $this->closes_at->isFuture());

        return $closed ? VoteStatus::Closed : VoteStatus::Open;
    }

    public function isOpen(): bool
    {
        return $this->status() === VoteStatus::Open;
    }
}
