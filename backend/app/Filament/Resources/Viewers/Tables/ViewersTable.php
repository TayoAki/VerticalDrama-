<?php

declare(strict_types=1);

namespace App\Filament\Resources\Viewers\Tables;

use App\Models\Viewer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Viewers, newest first, found by pasting a Viewer id into the search. Each
 * row says whether the Viewer has Plus now and until when, whether they
 * signed in with Apple, and when the account began and was deleted (merged
 * Viewers are deleted too, into the Viewer they signed in as).
 */
final class ViewersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Paste a Viewer id')
            ->columns([
                TextColumn::make('id')
                    ->label('Viewer')
                    ->fontFamily('mono')
                    ->copyable()
                    // An id is a UUID, so look it up whole: Postgres can't LIKE a uuid column.
                    ->searchable(query: fn (Builder $query, string $search) => Str::isUuid(trim($search))
                        ? $query->whereKey(trim($search))
                        : $query->whereRaw('1 = 0')),
                TextColumn::make('plus')
                    ->label('Plus')
                    ->badge()
                    ->state(fn (Viewer $record) => match (true) {
                        $record->hasPlus() => 'Plus',
                        $record->plus_expires_at !== null => 'Ended',
                        default => 'None',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'Plus' => 'success',
                        'Ended' => 'warning',
                        default => 'gray',
                    })
                    ->description(fn (Viewer $record) => match (true) {
                        $record->plus_expires_at === null => null,
                        $record->hasPlus() => 'Until '.$record->plus_expires_at->format('M j, Y').($record->plus_will_renew ? ', renews' : ''),
                        default => 'Ended '.$record->plus_expires_at->format('M j, Y'),
                    }),
                TextColumn::make('signed_in')
                    ->label('Signed in with Apple')
                    ->state(fn (Viewer $record) => $record->isSignedIn() ? 'Yes' : 'No'),
                TextColumn::make('created_at')->label('Created')->date(),
                TextColumn::make('deleted_at')
                    ->label('Deleted')
                    ->date()
                    ->placeholder('—')
                    ->description(fn (Viewer $record) => $record->merged_into_id === null ? null : "Merged into {$record->merged_into_id}"),
            ]);
    }
}
