<?php

declare(strict_types=1);

namespace App\Filament\Resources\Series\RelationManagers;

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\LinkCut;
use App\Domain\Catalogue\UnknownBunnyVideo;
use App\Domain\Catalogue\UploadCut;
use App\Domain\Trust\PutEpisodeBackUp;
use App\Models\Cut;
use App\Models\Episode;
use App\Models\Series;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * A Series' Episodes, each with its Anime and Real Cut. A Cut is either an
 * uploaded file (sent to Bunny by a queued job) or a pasted Bunny video ID.
 *
 * @method Series getOwnerRecord()
 */
final class EpisodesRelationManager extends RelationManager
{
    protected static string $relationship = 'episodes';

    /** How each Cut's form section can change it. */
    private const string KEEP = 'keep';

    private const string NONE = 'none';

    private const string UPLOAD = 'upload';

    private const string PASTE = 'paste';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('number')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->default(fn () => ($this->getOwnerRecord()->episodes()->max('number') ?? 0) + 1)
                    ->unique(modifyRuleUsing: fn ($rule) => $rule->where('series_id', $this->getOwnerRecord()->id), ignoreRecord: true),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('cliffhanger_at_seconds')
                    ->label('Cliffhanger at (seconds)')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->helperText('Where the Episode cuts away. The web landing page stops playback here.'),
                DateTimePicker::make('drops_at')
                    ->label('Drop')
                    ->required()
                    ->seconds(false)
                    ->default(fn () => now())
                    ->helperText('Viewers can watch the Episode from this moment.'),
                ...array_map(fn (CutKind $kind) => $this->cutSection($kind), CutKind::cases()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->modifyQueryUsing(fn ($query) => $query->with('cuts'))
            ->columns([
                TextColumn::make('number')->label('EP'),
                TextColumn::make('title'),
                TextColumn::make('cliffhanger_at_seconds')->label('Cliffhanger')->suffix(' s'),
                TextColumn::make('drops_at')->label('Drop')->dateTime(),
                ...array_map(fn (CutKind $kind) => TextColumn::make("{$kind->value}_status")
                    ->label(ucfirst($kind->value))
                    ->badge()
                    ->state(fn (Episode $record) => $this->cut($record, $kind)?->status->label() ?? 'No Cut')
                    ->color(fn (string $state) => match ($state) {
                        'Ready' => 'success',
                        'Failed' => 'danger',
                        'Processing' => 'warning',
                        default => 'gray',
                    }), CutKind::cases()),
                // Set from the reports queue; no Viewer can see the Episode meanwhile.
                TextColumn::make('taken_down')
                    ->label('')
                    ->badge()
                    ->color('danger')
                    ->state(fn (Episode $record) => $record->taken_down_at === null ? null : 'Taken down')
                    ->tooltip(fn (Episode $record) => $record->taken_down_at?->toDayDateTimeString()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(fn (array $data, Action $action) => $this->saveEpisode(new Episode, $data, $action)),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Episode $record) => [
                        ...$data,
                        'cuts' => collect(CutKind::cases())->mapWithKeys(fn (CutKind $kind) => [
                            $kind->value => ['source' => $this->cut($record, $kind) ? self::KEEP : self::NONE],
                        ])->all(),
                    ])
                    ->using(fn (Episode $record, array $data, Action $action) => $this->saveEpisode($record, $data, $action)),
                Action::make('putBackUp')
                    ->label('Put back up')
                    ->icon(Heroicon::OutlinedArrowUturnUp)
                    ->color('warning')
                    ->visible(fn (Episode $record) => $record->taken_down_at !== null)
                    ->requiresConfirmation()
                    ->modalDescription('Viewers can see and play it again.')
                    ->action(function (Episode $record) {
                        app(PutEpisodeBackUp::class)($record);

                        Notification::make()->success()->title('Episode is back up')->send();
                    }),
                DeleteAction::make(),
            ]);
    }

    private function cutSection(CutKind $kind): Section
    {
        $label = ucfirst($kind->value);

        return Section::make("{$label} Cut")
            ->statePath("cuts.{$kind->value}")
            ->columnSpanFull()
            ->schema([
                Radio::make('source')
                    ->hiddenLabel()
                    ->default(self::NONE)
                    ->options(function (?Episode $record) use ($kind) {
                        $current = $record ? $this->cut($record, $kind) : null;

                        return [
                            ...($current
                                ? [self::KEEP => "Keep the current video ({$current->status->label()})"]
                                : [self::NONE => 'No video yet']),
                            self::UPLOAD => 'Upload a file',
                            self::PASTE => 'Paste the ID of a video already in Bunny',
                        ];
                    })
                    ->live(),
                FileUpload::make('file')
                    ->label("{$label} video file")
                    ->disk(config('headcanon.cut_uploads_disk'))
                    ->directory('cut-uploads')
                    ->acceptedFileTypes(['video/mp4', 'video/quicktime'])
                    ->maxSize(512 * 1024)
                    ->required()
                    ->visible(fn (Get $get) => $get('source') === self::UPLOAD),
                TextInput::make('guid')
                    ->label('Bunny video ID')
                    ->required()
                    ->uuid()
                    ->helperText('Bunny → Stream → your library → the video → its Video ID.')
                    ->visible(fn (Get $get) => $get('source') === self::PASTE),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveEpisode(Episode $episode, array $data, Action $action): Episode
    {
        try {
            return DB::transaction(function () use ($episode, $data) {
                $episode->fill(Arr::except($data, 'cuts'));
                $this->getOwnerRecord()->episodes()->save($episode);

                foreach (CutKind::cases() as $kind) {
                    $cut = $data['cuts'][$kind->value] ?? [];
                    match ($cut['source'] ?? self::KEEP) {
                        self::UPLOAD => app(UploadCut::class)($episode, $kind, $cut['file']),
                        self::PASTE => app(LinkCut::class)($episode, $kind, $cut['guid']),
                        default => null,
                    };
                }

                return $episode;
            });
        } catch (UnknownBunnyVideo $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->body('Check the Video ID in Bunny → Stream → your library.')
                ->send();

            $action->halt();
        }
    }

    private function cut(Episode $episode, CutKind $kind): ?Cut
    {
        return $episode->cuts->first(fn (Cut $cut) => $cut->kind === $kind);
    }
}
