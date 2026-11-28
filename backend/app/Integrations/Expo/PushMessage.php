<?php

declare(strict_types=1);

namespace App\Integrations\Expo;

/**
 * One push notification to one device.
 */
final readonly class PushMessage
{
    /**
     * @param  string  $to  an Expo push token
     * @param  array<string, string|int>  $data  what the app reads when the notification is tapped
     */
    public function __construct(
        public string $to,
        public string $title,
        public string $body,
        public array $data,
    ) {}

    /**
     * The message as Expo's push API takes it.
     *
     * @return array<string, mixed>
     */
    public function toExpo(): array
    {
        return [
            'to' => $this->to,
            'title' => $this->title,
            'body' => $this->body,
            // Always a JSON object, even when empty.
            'data' => (object) $this->data,
            'sound' => 'default',
        ];
    }
}
