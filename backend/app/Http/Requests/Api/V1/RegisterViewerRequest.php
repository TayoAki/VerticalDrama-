<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

final class RegisterViewerRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'install_id' => ['required', 'uuid'],
            'platform' => ['required', 'in:ios,android'],
        ];
    }
}
