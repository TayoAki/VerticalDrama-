<?php

declare(strict_types=1);

namespace App\Domain\Votes;

use App\Models\Episode;
use App\Models\Option;
use App\Models\Viewer;
use App\Models\Vote;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A Vote as one Viewer sees it: its Options, the Viewer's own Ballot and, once
 * they have cast it or the Vote is closed, the results. Until then the counts
 * stay hidden, so nobody votes with the crowd.
 */
final readonly class VoteResults
{
    /**
     * @param  Collection<int, int>  $ballotCounts  each Option's Ballots, by Option id
     */
    private function __construct(
        public Vote $vote,
        public ?int $myOptionId,
        private Collection $ballotCounts,
    ) {}

    /** The Vote as `$viewer` sees it now, counted afresh. */
    public static function for(Vote $vote, Viewer $viewer): self
    {
        $vote->load(['options' => fn ($query) => $query->withCount('ballots')]);

        return self::counted($vote, $vote->ballots()->whereBelongsTo($viewer)->value('option_id'));
    }

    /**
     * The Vote as Staff see it in the CMS, where the counts always show. Load
     * its `options` with `withCount('ballots')` when listing many Votes.
     */
    public static function forStaff(Vote $vote): self
    {
        if (! $vote->relationLoaded('options') || $vote->options->contains(fn (Option $option) => $option->ballots_count === null)) {
            $vote->load(['options' => fn ($query) => $query->withCount('ballots')]);
        }

        return self::counted($vote, null);
    }

    private static function counted(Vote $vote, ?int $myOptionId): self
    {
        return new self(
            vote: $vote,
            myOptionId: $myOptionId,
            ballotCounts: $vote->options->mapWithKeys(fn (Option $option) => [$option->id => (int) $option->ballots_count]),
        );
    }

    public function status(): VoteStatus
    {
        return $this->vote->status();
    }

    /**
     * @return Collection<int, Option>
     */
    public function options(): Collection
    {
        return $this->vote->options;
    }

    /** Whether the Viewer may see the counts: once they have voted, or the Vote is closed. */
    public function revealed(): bool
    {
        return $this->myOptionId !== null || $this->status() === VoteStatus::Closed;
    }

    /** The Option Staff picked as the winner, once the Vote is closed. */
    public function winningOptionId(): ?int
    {
        return $this->status() === VoteStatus::Closed ? $this->vote->winning_option_id : null;
    }

    /** The Option with the most Ballots, Option 1 on a tie: what Staff are offered as the winner. */
    public function leader(): ?Option
    {
        return $this->options()->reduce(
            fn (?Option $leader, Option $option) => $leader === null || $this->ballotCount($option) > $this->ballotCount($leader) ? $option : $leader,
        );
    }

    /**
     * When the next Episode of the Vote's Series drops, if one is scheduled
     * (and not taken down), so the results card can say when the story goes on
     * (flow 9). It counts with a query, so ask only when showing it.
     */
    public function nextEpisodeDropsAt(): ?CarbonImmutable
    {
        $dropsAt = Episode::query()
            ->whereIn('series_id', Episode::query()->whereKey($this->vote->episode_id)->select('series_id'))
            ->where('drops_at', '>', now())
            ->whereNull('taken_down_at')
            ->orderBy('drops_at')
            ->value('drops_at');

        return $dropsAt === null ? null : CarbonImmutable::parse($dropsAt);
    }

    public function totalBallots(): int
    {
        return $this->ballotCounts->sum();
    }

    public function ballotCount(Option $option): int
    {
        return $this->ballotCounts[$option->id] ?? 0;
    }

    /**
     * The Option's share of the Ballots as a whole percentage. The Options'
     * percentages add up to 100 (largest remainder), or are all 0 before any
     * Ballot.
     */
    public function percent(Option $option): int
    {
        return $this->percents()[$option->id] ?? 0;
    }

    /**
     * @return array<int, int> by Option id
     */
    private function percents(): array
    {
        $total = $this->totalBallots();
        if ($total === 0) {
            return $this->ballotCounts->map(fn () => 0)->all();
        }

        $percents = [];
        $remainders = [];
        foreach ($this->ballotCounts as $id => $count) {
            $percents[$id] = intdiv($count * 100, $total);
            $remainders[$id] = $count * 100 % $total;
        }
        // The points lost to rounding down go to the largest remainders, the first Option on a tie.
        arsort($remainders);
        foreach (array_slice(array_keys($remainders), 0, 100 - array_sum($percents)) as $id) {
            $percents[$id]++;
        }

        return $percents;
    }
}
