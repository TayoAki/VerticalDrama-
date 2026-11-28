<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PushToken;
use App\Models\Viewer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PushToken>
 */
final class PushTokenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'viewer_id' => Viewer::factory(),
            'token' => 'ExponentPushToken['.Str::random(22).']',
            'platform' => 'ios',
        ];
    }
}
