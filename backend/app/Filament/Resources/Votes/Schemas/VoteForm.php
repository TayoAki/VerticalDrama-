<?php

declare(strict_types=1);

namespace App\Filament\Resources\Votes\Schemas;

use App\Models\Episode;
use App\Models\Vote;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A Vote's form: the Episode it asks about, the question, its two Options,
 * when it closes, and the later Episode that resolves it.
 */
final class VoteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('The Vote')
                    ->columns(2)
                    ->schema([
                        Select::make('episode_id')
                            ->label('Episode')
                            ->required()
                            ->searchable()
                            ->live()
                            ->options(fn (?Vote $record) => self::episodeOptions(
                                Episode::query()->where(fn (Builder $query) => $query
                                    ->whereDoesntHave('vote')
                                    ->when($record, fn (Builder $query) => $query->orWhereKey($record->episode_id))),
                            ))
                            ->disabledOn('edit')
                            ->helperText('The card appears at this Episode’s Cliffhanger. Each Episode has at most one Vote.'),
                        DateTimePicker::make('closes_at')
                            ->label('Closes at')
                            ->seconds(false)
                            ->helperText('Leave empty to keep it open until you close it.'),
                        TextInput::make('question')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Paired with Harry for the year. What does she do?')
                            ->columnSpanFull(),
                    ]),
                Section::make('Options')
                    ->description('Write each as a line of dialogue or an action.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('first_option')
                            ->label('Option 1')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('“Professor, I want a new partner.”'),
                        TextInput::make('second_option')
                            ->label('Option 2')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('She shrinks his ego. Literally.'),
                    ]),
                Section::make('Resolution')
                    ->schema([
                        Select::make('resolved_by_episode_id')
                            ->label('Resolved by')
                            ->searchable()
                            ->options(function (Get $get) {
                                $episode = Episode::query()->find($get('episode_id'));

                                return $episode === null ? [] : self::episodeOptions(
                                    Episode::query()->whereBelongsTo($episode->series)->where('number', '>', $episode->number),
                                );
                            })
                            ->helperText('The Episode that plays out the winning Option. When it Drops, voters hear that their ending dropped.'),
                    ]),
            ]);
    }

    /**
     * @param  Builder<Episode>  $episodes
     * @return Collection<int, string>
     */
    private static function episodeOptions(Builder $episodes): Collection
    {
        return $episodes->with('series')
            ->orderBy('series_id')
            ->orderBy('number')
            ->get()
            ->mapWithKeys(fn (Episode $episode) => [$episode->id => "{$episode->series->title} · EP {$episode->number} · {$episode->title}"]);
    }
}
