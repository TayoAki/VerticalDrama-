<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reports;

use App\Domain\Trust\ReportReason;
use App\Domain\Trust\ReportStatus;
use App\Filament\Resources\Reports\Pages\ListReports;
use App\Filament\Resources\Reports\Tables\ReportsTable;
use App\Models\Report;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * The reports queue (flow 20): Viewers' reports on Episodes, which Staff
 * resolve, dismiss or act on by taking the Episode down. Every Series is fan
 * fiction of someone else's IP, so intellectual property reports, and
 * characters who look under 18, need handling fast.
 */
final class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    public static function table(Table $table): Table
    {
        return ReportsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        // Reports come from the app.
        return false;
    }

    /** The open reports, in the navigation. */
    public static function getNavigationBadge(): ?string
    {
        $open = Report::query()->where('status', ReportStatus::Open)->count();

        return $open === 0 ? null : (string) $open;
    }

    /** Red while an intellectual property or under-18 report is open. */
    public static function getNavigationBadgeColor(): string
    {
        $urgent = array_map(fn (ReportReason $reason) => $reason->value, array_filter(ReportReason::cases(), fn (ReportReason $reason) => $reason->isUrgent()));

        return Report::query()->where('status', ReportStatus::Open)->whereIn('reason', $urgent)->exists() ? 'danger' : 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReports::route('/'),
        ];
    }
}
