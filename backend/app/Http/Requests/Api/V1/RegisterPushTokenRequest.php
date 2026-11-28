<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

final class RegisterPushTokenRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // An Expo push token, e.g. ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx].
            'token' => ['required', 'string', 'max:255', 'regex:/^Expo(nent)?PushToken\[[^\]]+\]$/'],
            'platform' => ['required', 'in:ios,android'],
        ];
    }

    public function token(): string
    {
        return $this->string('token')->toString();
    }

    public function platform(): string
    {
        return $this->string('platform')->toString();
    }
}
