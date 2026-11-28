<?php

declare(strict_types=1);

namespace App\Filament\Resources\Series\Pages;

use App\Domain\Catalogue\AdultCharactersNotConfirmed;
use App\Domain\Catalogue\AiGenerationNotDisclosed;
use App\Domain\Catalogue\SaveSeries;
use App\Filament\Resources\Series\SeriesResource;
use App\Models\Series;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

final class CreateSeries extends CreateRecord
{
    protected static string $resource = SeriesResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Series
    {
        try {
            return app(SaveSeries::class)(
                new Series,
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
