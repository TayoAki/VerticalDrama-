<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\Tables;

use App\Models\Partner;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('series'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('handle')->searchable()->placeholder('—'),
                TextColumn::make('revenue_share_percent')
                    ->label('Revenue share')
                    ->state(fn (Partner $record) => $record->revenueShareLabel())
                    ->sortable(),
                TextColumn::make('series_count')
                    ->label('Makes')
                    ->formatStateUsing(fn (int $state) => "{$state} Series"),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
