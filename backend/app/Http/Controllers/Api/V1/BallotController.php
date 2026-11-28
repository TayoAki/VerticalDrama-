<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Access\NoEpisodeAccess;
use App\Domain\Votes\AlreadyVoted;
use App\Domain\Votes\CastBallot;
use App\Domain\Votes\VoteClosed;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CastBallotRequest;
use App\Http\Resources\V1\VoteResource;
use App\Models\Viewer;
use App\Models\Vote;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class BallotController extends Controller
{
    public function store(CastBallotRequest $request, Vote $vote, #[CurrentUser('sanctum')] Viewer $viewer, CastBallot $castBallot): JsonResponse
    {
        try {
            $results = $castBallot($viewer, $vote, $request->option());
        } catch (NoEpisodeAccess) {
            abort(403, 'Only Viewers who can watch this Episode vote on it.');
        } catch (VoteClosed $closed) {
            abort(422, $closed->getMessage());
        } catch (AlreadyVoted $alreadyVoted) {
            abort(409, $alreadyVoted->getMessage());
        }

        return response()->json(['vote' => VoteResource::make($results)], 201);
    }
}
