<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

final class SaveProgressRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Episodes run 45–90 seconds; the ceiling only turns away nonsense.
            'position_seconds' => ['required', 'numeric', 'min:0', 'max:3600'],
            'completed' => ['required', 'boolean'],
        ];
    }

    /** The position in whole seconds (players report fractions). */
    public function positionSeconds(): int
    {
        return (int) floor((float) $this->input('position_seconds'));
    }

    public function completed(): bool
    {
        return $this->boolean('completed');
    }
}
