<?php

declare(strict_types=1);

namespace App\Filament\Resources\Votes\Pages;

use App\Domain\Votes\SaveVote;
use App\Filament\Resources\Votes\VoteResource;
use App\Models\Episode;
use App\Models\Vote;
use Filament\Resources\Pages\CreateRecord;

final class CreateVote extends CreateRecord
{
    protected static string $resource = VoteResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Vote
    {
        return app(SaveVote::class)(
            new Vote,
            Episode::query()->findOrFail($data['episode_id']),
            question: $data['question'],
            options: [$data['first_option'], $data['second_option']],
            closesAt: $data['closes_at'] ?? null,
            resolvedBy: Episode::query()->find($data['resolved_by_episode_id'] ?? null),
        );
    }
}
