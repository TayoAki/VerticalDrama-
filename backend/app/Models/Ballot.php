<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BallotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Viewer's pick of one Option in one Vote. A Viewer casts at most one
 * Ballot per Vote and can't change it; the unique (vote, viewer) index
 * enforces that.
 *
 * @property int $id
 * @property int $vote_id
 * @property string $viewer_id
 * @property int $option_id
 * @property-read Vote $vote
 * @property-read Viewer $viewer
 * @property-read Option $option
 */
#[Fillable(['viewer_id', 'option_id'])]
class Ballot extends Model
{
    /** @use HasFactory<BallotFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Vote, $this>
     */
    public function vote(): BelongsTo
    {
        return $this->belongsTo(Vote::class);
    }

    /**
     * @return BelongsTo<Viewer, $this>
     */
    public function viewer(): BelongsTo
    {
        return $this->belongsTo(Viewer::class);
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function option(): BelongsTo
    {
        return $this->belongsTo(Option::class);
    }
}
