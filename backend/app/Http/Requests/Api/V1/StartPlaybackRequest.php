<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Catalogue\CutKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StartPlaybackRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'cut' => ['nullable', Rule::enum(CutKind::class)],
        ];
    }

    /** The Cut the Viewer asked for, or null for their preferred Cut. */
    public function cut(): ?CutKind
    {
        return $this->enum('cut', CutKind::class);
    }
}
