<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Catalogue\CutKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /me changes only the settings it names, so each field is
 * `sometimes|required`: absent leaves it alone, present must be valid.
 */
final class UpdateMeRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'preferred_cut' => ['sometimes', 'required', Rule::enum(CutKind::class)],
        ];
    }

    /** The Cut the Viewer wants by default, or null to leave it as it is. */
    public function preferredCut(): ?CutKind
    {
        return $this->has('preferred_cut') ? $this->enum('preferred_cut', CutKind::class) : null;
    }
}
