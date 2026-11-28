<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Votes\VoteResults;
use App\Models\Option;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The contract's `Vote` shape, as one Viewer sees it. `ballot_count`,
 * `percent` and `total_ballots` appear only once they have voted or the Vote
 * is closed. `next_episode_drops_at` is when the Series' next Episode drops,
 * or null.
 *
 * @mixin VoteResults
 */
final class VoteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $vote = $this->vote;
        $revealed = $this->revealed();

        return [
            'id' => $vote->id,
            'question' => $vote->question,
            'status' => $this->status(),
            'closes_at' => $vote->closes_at,
            'options' => $this->options()->map(fn (Option $option) => [
                'id' => $option->id,
                'label' => $option->label,
                ...($revealed ? ['ballot_count' => $this->ballotCount($option), 'percent' => $this->percent($option)] : []),
            ])->all(),
            'my_option_id' => $this->myOptionId,
            ...($revealed ? ['total_ballots' => $this->totalBallots()] : []),
            'winning_option_id' => $this->winningOptionId(),
            'next_episode_drops_at' => $this->nextEpisodeDropsAt(),
        ];
    }
}
