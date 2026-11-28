<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reports\Tables;

use App\Domain\Trust\CloseReport;
use App\Domain\Trust\ReportReason;
use App\Domain\Trust\ReportStatus;
use App\Domain\Trust\TakeDownEpisode;
use App\Models\Report;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * The queue: open reports, oldest first, filterable by reason and status.
 * Each open report can be resolved, dismissed, or acted on by taking its
 * Episode down, which resolves every open report on that Episode.
 */
final class ReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['episode.series', 'resolver']))
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('created_at')->label('Reported')->dateTime()->sortable(),
                TextColumn::make('episode')
                    ->label('Episode')
                    ->state(fn (Report $record) => "{$record->episode->series->title} · EP {$record->episode->number}")
                    ->description(fn (Report $record) => $record->episode->title),
                TextColumn::make('reason')
                    ->badge()
                    ->formatStateUsing(fn (ReportReason $state) => $state->label())
                    ->color(fn (ReportReason $state) => $state->isUrgent() ? 'danger' : 'gray'),
                TextColumn::make('details')->wrap()->placeholder('No details'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ReportStatus $state) => $state->label())
                    ->color(fn (ReportStatus $state) => $state === ReportStatus::Open ? 'warning' : 'gray'),
                TextColumn::make('episode_state')
                    ->label('Episode now')
                    ->state(fn (Report $record) => $record->episode->taken_down_at === null ? 'Up' : 'Taken down')
                    ->badge()
                    ->color(fn (string $state) => $state === 'Up' ? 'success' : 'danger'),
                TextColumn::make('resolver.name')
                    ->label('Closed by')
                    ->description(fn (Report $record) => $record->resolved_at?->toDayDateTimeString())
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ReportStatus::cases())->mapWithKeys(fn (ReportStatus $status) => [$status->value => $status->label()]))
                    ->default(ReportStatus::Open->value),
                SelectFilter::make('reason')
                    ->options(collect(ReportReason::cases())->mapWithKeys(fn (ReportReason $reason) => [$reason->value => $reason->label()])),
            ])
            ->recordActions([
                self::closeAction('resolve', ReportStatus::Resolved, 'Resolve', Heroicon::OutlinedCheckCircle),
                self::closeAction('dismiss', ReportStatus::Dismissed, 'Dismiss', Heroicon::OutlinedXCircle),
                Action::make('takeDown')
                    ->label('Take Episode down')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->visible(fn (Report $record) => $record->episode->taken_down_at === null)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Report $record) => "Take down {$record->episode->series->title} · EP {$record->episode->number}?")
                    ->modalDescription('Viewers can’t play, vote on or open it in the app or on the web until Staff put it back up from its Series. Every open report on it is resolved.')
                    ->modalSubmitActionLabel('Take it down')
                    ->action(function (Report $record) {
                        app(TakeDownEpisode::class)($record->episode, self::staff());

                        Notification::make()->success()->title('Episode taken down')->send();
                    }),
            ]);
    }

    private static function closeAction(string $name, ReportStatus $outcome, string $label, Heroicon $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color('gray')
            ->visible(fn (Report $record) => $record->isOpen())
            ->action(function (Report $record) use ($outcome) {
                app(CloseReport::class)($record, self::staff(), $outcome);

                Notification::make()->success()->title("Report {$outcome->value}")->send();
            });
    }

    private static function staff(): User
    {
        $staff = Auth::guard('web')->user();
        assert($staff instanceof User);

        return $staff;
    }
}
