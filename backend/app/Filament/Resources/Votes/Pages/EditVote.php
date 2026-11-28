<?php

declare(strict_types=1);

namespace App\Filament\Resources\Votes\Pages;

use App\Domain\Votes\SaveVote;
use App\Filament\Resources\Votes\Actions\CloseVoteAction;
use App\Filament\Resources\Votes\VoteResource;
use App\Models\Episode;
use App\Models\Vote;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @property Vote $record
 */
final class EditVote extends EditRecord
{
    protected static string $resource = VoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CloseVoteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            ...$data,
            'first_option' => $this->record->options->firstWhere('position', 1)?->label,
            'second_option' => $this->record->options->firstWhere('position', 2)?->label,
        ];
    }

    /**
     * @param  Vote  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Vote
    {
        return app(SaveVote::class)(
            $record,
            $record->episode,
            question: $data['question'],
            options: [$data['first_option'], $data['second_option']],
            closesAt: $data['closes_at'] ?? null,
            resolvedBy: Episode::query()->find($data['resolved_by_episode_id'] ?? null),
        );
    }
}
