<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Catalogue\CutKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMeRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'preferred_cut' => ['required', Rule::enum(CutKind::class)],
        ];
    }

    public function preferredCut(): CutKind
    {
        return $this->enum('preferred_cut', CutKind::class);
    }
}
