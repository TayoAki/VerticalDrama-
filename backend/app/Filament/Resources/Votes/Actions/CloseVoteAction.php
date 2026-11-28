<?php

declare(strict_types=1);

namespace App\Filament\Resources\Votes\Actions;

use App\Domain\Votes\CloseVote;
use App\Domain\Votes\VoteResults;
use App\Models\Option;
use App\Models\Vote;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * "Close and pick winner": Staff close a Vote and mark the winning Option,
 * which starts with the one in the lead. Shown until the Vote has a winner.
 */
final class CloseVoteAction
{
    public static function make(): Action
    {
        return Action::make('close')
            ->label('Close and pick winner')
            ->icon(Heroicon::OutlinedTrophy)
            ->color('warning')
            ->visible(fn (Vote $record) => $record->winning_option_id === null)
            ->modalHeading('Close this Vote')
            ->modalDescription('Viewers can’t vote once it closes. They see the results and the winning Option.')
            ->modalSubmitActionLabel('Close the Vote')
            ->schema([
                Radio::make('winning_option_id')
                    ->label('Winning Option')
                    ->required()
                    ->options(function (Vote $record) {
                        $results = VoteResults::forStaff($record);

                        return $results->options()->mapWithKeys(fn (Option $option) => [
                            $option->id => "{$option->label} ({$results->ballotCount($option)} Ballots · {$results->percent($option)}%)",
                        ]);
                    })
                    ->default(function (Vote $record) {
                        $results = VoteResults::forStaff($record);

                        // The leader, or Option 1 on a tie.
                        return $results->options()->sortByDesc(fn (Option $option) => $results->ballotCount($option))->first()?->id;
                    }),
            ])
            ->action(function (Vote $record, array $data) {
                app(CloseVote::class)($record, $record->options()->findOrFail($data['winning_option_id']));

                Notification::make()->success()->title('Vote closed')->send();
            });
    }
}
