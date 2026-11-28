<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Partners\RevenueReport;
use App\Domain\Partners\RevenueReportCsv;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Partner revenue report (flow 23): for the days Staff pick, the Plus
 * subscriptions each Series' paywall started, the revenue they brought in and
 * each Partner's share, with a CSV of each table for payouts.
 *
 * @property-read ?RevenueReport $report null until Staff pick a valid run of days
 */
final class PartnerRevenue extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $title = 'Partner revenue';

    protected string $view = 'filament.pages.partner-revenue';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** It opens on this month so far, in UTC. */
    public function mount(): void
    {
        $today = CarbonImmutable::now('UTC');

        $this->form->fill([
            'first_day' => $today->startOfMonth()->toDateString(),
            'last_day' => $today->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(2)
            ->components([
                DatePicker::make('first_day')->label('From')->required()->live(),
                DatePicker::make('last_day')->label('To')->required()->live(),
            ]);
    }

    #[Computed]
    public function report(): ?RevenueReport
    {
        $firstDay = $this->day('first_day');
        $lastDay = $this->day('last_day');

        if ($firstDay === null || $lastDay === null || $lastDay->lessThan($firstDay)) {
            return null;
        }

        return RevenueReport::forDays($firstDay, $lastDay);
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->csvAction('downloadPartnersCsv', 'Partners CSV', RevenueReportCsv::partnersFilename(...), RevenueReportCsv::partners(...)),
            $this->csvAction('downloadSeriesCsv', 'Series CSV', RevenueReportCsv::seriesFilename(...), RevenueReportCsv::series(...)),
        ];
    }

    /**
     * @param  Closure(RevenueReport): string  $filename
     * @param  Closure(RevenueReport): string  $csv
     */
    private function csvAction(string $name, string $label, Closure $filename, Closure $csv): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->disabled(fn () => $this->report === null)
            ->action(function () use ($filename, $csv): ?StreamedResponse {
                $report = $this->report;
                if ($report === null) {
                    return null;
                }

                $contents = $csv($report);

                return response()->streamDownload(
                    function () use ($contents) {
                        echo $contents;
                    },
                    $filename($report),
                    ['Content-Type' => 'text/csv; charset=UTF-8'],
                );
            });
    }

    /** A date the form holds, as a UTC calendar day. */
    private function day(string $field): ?CarbonImmutable
    {
        $value = $this->data[$field] ?? null;
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'UTC')->startOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
