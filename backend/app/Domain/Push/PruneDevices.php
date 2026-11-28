<?php

declare(strict_types=1);

namespace App\Domain\Push;

use App\Integrations\Expo\PushReceipt;
use App\Integrations\Expo\PushTicket;
use App\Models\PushToken;
use Illuminate\Support\Facades\Log;

/**
 * Acts on what Expo said about pushes: forgets every device Apple or Google
 * reported unregistered (the app was uninstalled, or the Viewer turned
 * notifications off), so it gets no more pushes, and logs any other failure.
 * Both a push's ticket (`NotifyViewers`) and its receipt (`CheckPushReceipts`)
 * can say so. The app registers its token again on its next launch with
 * permission.
 */
final class PruneDevices
{
    /**
     * @param  array<string, PushTicket|PushReceipt>  $answers  Expo's answer for each device token
     * @param  string  $failure  what to log for any other error
     */
    public static function after(array $answers, string $failure): void
    {
        $unregistered = [];
        foreach ($answers as $token => $answer) {
            if ($answer->deviceNotRegistered()) {
                $unregistered[] = (string) $token;
            } elseif ($answer->error !== null) {
                Log::warning($failure, ['error' => $answer->error]);
            }
        }

        if ($unregistered !== []) {
            PushToken::query()->whereIn('token', $unregistered)->delete();
        }
    }
}
