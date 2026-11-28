<?php

declare(strict_types=1);

namespace App\Filament\Resources\Series\Schemas;

use App\Domain\Catalogue\SeriesStatus;
use App\Domain\Catalogue\Trope;
use App\Models\Partner;
use App\Models\Series;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

final class SeriesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('The Series')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->helperText('Used in links, e.g. /s/miss-malfoid/e/1. Changing it breaks links already shared.'),
                        TextInput::make('world')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Harry Potter')
                            ->helperText('The canon this Series is set in.'),
                        Select::make('trope')
                            ->required()
                            ->options(collect(Trope::cases())->mapWithKeys(fn (Trope $trope) => [$trope->value => $trope->label()])),
                        Textarea::make('synopsis')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                        FileUpload::make('poster_path')
                            ->label('Poster')
                            ->image()
                            ->disk(Series::POSTER_DISK)
                            ->directory('posters')
                            ->visibility('public')
                            ->helperText('Portrait (2:3). Shown in Discover, on the Series page and in link previews.'),
                    ]),
                Section::make('Publishing')
                    ->columns(2)
                    ->schema([
                        ToggleButtons::make('status')
                            ->required()
                            ->inline()
                            ->default(SeriesStatus::ComingSoon->value)
                            ->options(collect(SeriesStatus::cases())->mapWithKeys(fn (SeriesStatus $status) => [$status->value => $status->label()]))
                            ->helperText('Coming soon Series appear in Discover with their Drop date. Live ones can be watched.'),
                        DateTimePicker::make('drops_at')
                            ->label('Drop date')
                            ->seconds(false),
                        TextInput::make('free_episode_count')
                            ->label('Free episode count')
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->default(7)
                            ->helperText('Episodes up to this number are free; the next one is the Paywall point.'),
                        TextInput::make('sort_order')
                            ->required()
                            ->integer()
                            ->default(0)
                            ->helperText('Lower numbers come first within a Trope in Discover.'),
                        Checkbox::make('adult_characters_confirmed')
                            ->label('Every character in this Series is 18 or older')
                            ->helperText('Required before the Series can be Live.')
                            ->columnSpanFull(),
                        Checkbox::make('ai_generated_disclosed')
                            ->label('Includes AI-generated content')
                            ->helperText('Required before the Series can be Live. Its page tells Viewers the Episodes are made with AI.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Partner')
                    ->schema([
                        Select::make('partner_id')
                            ->label('Partner')
                            ->searchable()
                            ->options(fn () => Partner::query()->orderBy('name')->pluck('name', 'id'))
                            ->placeholder('None: Headcanon makes it')
                            ->helperText('The outside fan-fiction page that makes this Series. It earns its revenue share of the Plus revenue this Series’ paywall brings in.'),
                    ]),
            ]);
    }
}
