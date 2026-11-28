<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

final class SignInWithAppleRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'identity_token' => ['required', 'string', 'max:8192'],
            // Accepted as the contract allows, but unused: nothing exchanges it
            // with Apple yet (see ticket 10's Comments on token revocation).
            'authorization_code' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ];
    }

    public function identityToken(): string
    {
        return $this->string('identity_token')->toString();
    }
}
