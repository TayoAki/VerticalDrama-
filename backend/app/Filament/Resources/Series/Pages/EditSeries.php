<?php

declare(strict_types=1);

namespace App\Filament\Resources\Series\Pages;

use App\Domain\Catalogue\AdultCharactersNotConfirmed;
use App\Domain\Catalogue\AiGenerationNotDisclosed;
use App\Domain\Catalogue\SaveSeries;
use App\Filament\Resources\Series\SeriesResource;
use App\Models\Series;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * @property Series $record
 */
final class EditSeries extends EditRecord
{
    protected static string $resource = SeriesResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            ...Arr::except($data, ['adult_characters_confirmed_at', 'ai_generated_disclosed_at']),
            'adult_characters_confirmed' => $this->record->adult_characters_confirmed_at !== null,
            'ai_generated_disclosed' => $this->record->ai_generated_disclosed_at !== null,
        ];
    }

    /**
     * @param  Series  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Series
    {
        try {
            return app(SaveSeries::class)(
                $record,
                Arr::except($data, ['adult_characters_confirmed', 'ai_generated_disclosed']),
                (bool) ($data['adult_characters_confirmed'] ?? false),
                (bool) ($data['ai_generated_disclosed'] ?? false),
            );
        } catch (AdultCharactersNotConfirmed $exception) {
            throw ValidationException::withMessages(['data.adult_characters_confirmed' => $exception->getMessage()]);
        } catch (AiGenerationNotDisclosed $exception) {
            throw ValidationException::withMessages(['data.ai_generated_disclosed' => $exception->getMessage()]);
        }
    }
}
