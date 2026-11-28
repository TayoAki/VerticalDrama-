<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Trust\ReportReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ReportEpisodeRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function reason(): ReportReason
    {
        return $this->enum('reason', ReportReason::class);
    }

    public function details(): ?string
    {
        $details = trim((string) $this->input('details'));

        return $details === '' ? null : $details;
    }
}
