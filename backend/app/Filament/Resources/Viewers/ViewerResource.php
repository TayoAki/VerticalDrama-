<?php

declare(strict_types=1);

namespace App\Filament\Resources\Viewers;

use App\Filament\Resources\Viewers\Pages\ListViewers;
use App\Filament\Resources\Viewers\Tables\ViewersTable;
use App\Models\Viewer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The Viewers lookup, for support: Staff find a Viewer by id and see their
 * Plus (mirrored from RevenueCat), whether they signed in with Apple, and when
 * the account began and was deleted. Read-only: RevenueCat is the source of
 * truth for Plus (ADR 0003), and a Viewer's account is theirs to change.
 */
final class ViewerResource extends Resource
{
    protected static ?string $model = Viewer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    public static function table(Table $table): Table
    {
        return ViewersTable::configure($table);
    }

    /** Deleted and merged Viewers too: support may be asked about either. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withTrashed();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListViewers::route('/'),
        ];
    }
}
