<?php

declare(strict_types=1);

namespace App\Filament\Resources\Votes\Tables;

use App\Domain\Votes\VoteResults;
use App\Domain\Votes\VoteStatus;
use App\Filament\Resources\Votes\Actions\CloseVoteAction;
use App\Models\Vote;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Every Vote with its live counts: each Option's Ballots and share, and the
 * total. The table refreshes itself while it is open.
 */
final class VotesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['episode.series', 'options' => fn ($query) => $query->withCount('ballots')])
                ->withCount('ballots'))
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('episode')
                    ->label('Episode')
                    ->state(fn (Vote $record) => "{$record->episode->series->title} · EP {$record->episode->number}")
                    ->description(fn (Vote $record) => $record->episode->title),
                TextColumn::make('question')->wrap()->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (Vote $record) => $record->status())
                    ->formatStateUsing(fn (VoteStatus $state) => $state->label())
                    ->color(fn (VoteStatus $state) => $state === VoteStatus::Open ? 'success' : 'gray'),
                ...array_map(fn (int $position) => TextColumn::make($position === 1 ? 'first_option' : 'second_option')
                    ->label("Option {$position}")
                    ->state(function (Vote $record) use ($position) {
                        $results = VoteResults::forStaff($record);
                        $option = $results->options()->firstWhere('position', $position);

                        return $option === null ? null : "{$results->ballotCount($option)} Ballots · {$results->percent($option)}%";
                    })
                    ->description(fn (Vote $record) => $record->options->firstWhere('position', $position)?->label, position: 'above')
                    ->icon(fn (Vote $record) => $record->winning_option_id !== null
                        && $record->winning_option_id === $record->options->firstWhere('position', $position)?->id ? 'heroicon-o-trophy' : null)
                    ->wrap(), [1, 2]),
                TextColumn::make('ballots_count')->label('Ballots')->sortable(),
                TextColumn::make('closes_at')->label('Closes')->dateTime()->placeholder('When Staff close it'),
            ])
            ->recordActions([
                CloseVoteAction::make(),
                EditAction::make(),
            ]);
    }
}
