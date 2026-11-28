<?php

declare(strict_types=1);

namespace App\Filament\Resources\Series\Tables;

use App\Domain\Catalogue\SeriesStatus;
use App\Domain\Catalogue\Trope;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class SeriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('episodes'))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('world')->searchable(),
                TextColumn::make('trope')->formatStateUsing(fn (Trope $state) => $state->label()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (SeriesStatus $state) => $state->label())
                    ->color(fn (SeriesStatus $state) => $state === SeriesStatus::Live ? 'success' : 'gray'),
                TextColumn::make('drops_at')->label('Drop date')->dateTime()->sortable(),
                TextColumn::make('episodes_count')->label('Episodes'),
                TextColumn::make('sort_order')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
