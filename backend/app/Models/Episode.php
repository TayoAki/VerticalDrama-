<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Closure;
use Database\Factories\EpisodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
 * @property-read Collection<int, WatchProgress> $watchProgress
 * @property-read Vote|null $vote
 * @property-read Collection<int, Like> $likes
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

    /**
     * Episodes past their Drop. Before it an Episode is invisible to Viewers.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dropped(Builder $query): void
    {
        $query->where('drops_at', '<=', now());
    }

    /**
     * Every Viewer's progress in this Episode. Eager-load it constrained to one
     * Viewer (`whereBelongsTo($viewer)`) when listing Episodes.
     *
     * @return HasMany<WatchProgress, $this>
     */
    public function watchProgress(): HasMany
    {
        return $this->hasMany(WatchProgress::class);
    }

    /**
     * The Episode's Vote on what happens next, if Staff attached one.
     *
     * @return HasOne<Vote, $this>
     */
    public function vote(): HasOne
    {
        return $this->hasOne(Vote::class);
    }

    /** One Viewer's progress in this Episode, from the loaded `watchProgress`. */
    public function progressOf(?Viewer $viewer): ?WatchProgress
    {
        return $viewer === null ? null : $this->watchProgress->firstWhere('viewer_id', $viewer->id);
    }

    /**
     * The Votes this Episode resolves: their Ballot holders get "Your ending
     * dropped" when it Drops.
     *
     * @return HasMany<Vote, $this>
     */
    public function resolvedVotes(): HasMany
    {
        return $this->hasMany(Vote::class, 'resolved_by_episode_id');
    }

    /**
     * For `withExists()`: sets `voted_for_this`, whether this Episode resolves
     * a closed Vote whose winning Option is the one the Viewer picked, so it
     * can say "You voted for this" (flow 9).
     *
     * @return array<string, Closure(Builder<Vote>): mixed>
     */
    public static function votedForBy(Viewer $viewer): array
    {
        return ['resolvedVotes as voted_for_this' => fn (Builder $query) => $query
            ->whereNotNull('winning_option_id')
            ->where(fn (Builder $closed) => $closed->whereNotNull('closed_at')->orWhere('closes_at', '<=', now()))
            ->whereHas('ballots', fn (Builder $ballots) => $ballots
                ->whereBelongsTo($viewer)
                ->whereColumn('ballots.option_id', 'votes.winning_option_id'))];
    }

    /** Whether Staff took the Episode down; nobody can see it until they put it back up. */
    public function isTakenDown(): bool
    {
        return $this->taken_down_at !== null;
    }

    /**
     * @return HasMany<Like, $this>
     */
    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }
}
