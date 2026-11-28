<?php

declare(strict_types=1);

namespace App\Integrations\Expo;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Expo's push API (https://docs.expo.dev/push-notifications/sending-notifications/).
 *
 * Messages go in batches of at most 100 and receipt ids in batches of at most
 * 1000, Expo's limits per request. A batch that fails with 429, a 5xx or a
 * network error is retried with exponential backoff, as Expo asks; any other
 * failure (a malformed request, a bad access token) throws at once.
 */
final readonly class HttpExpoPush implements ExpoPush
{
    public const string BASE_URL = 'https://exp.host/--/api/v2/push';

    public const int MESSAGES_PER_REQUEST = 100;

    public const int RECEIPTS_PER_REQUEST = 1000;

    /**
     * @param  string|null  $accessToken  needed only with "Enhanced security for push notifications" on
     */
    public function __construct(private ?string $accessToken = null) {}

    public function send(array $messages): array
    {
        $tickets = [];
        foreach (array_chunk($messages, self::MESSAGES_PER_REQUEST) as $batch) {
            $answered = $this->request()
                ->post('/send', array_map(fn (PushMessage $message) => $message->toExpo(), $batch))
                ->json('data', []);

            // Tickets come back in the order the messages were sent.
            foreach (array_keys($batch) as $index) {
                $ticket = $answered[$index] ?? [];
                $tickets[] = ($ticket['status'] ?? null) === 'ok'
                    ? new PushTicket((string) $ticket['id'])
                    : new PushTicket(null, $ticket['details']['error'] ?? 'UnknownError');
            }
        }

        return $tickets;
    }

    public function receipts(array $receiptIds): array
    {
        $receipts = [];
        foreach (array_chunk($receiptIds, self::RECEIPTS_PER_REQUEST) as $batch) {
            $answered = $this->request()->post('/getReceipts', ['ids' => $batch])->json('data', []);

            foreach ($answered as $receiptId => $receipt) {
                $receipts[(string) $receiptId] = new PushReceipt(
                    ($receipt['status'] ?? null) === 'ok' ? null : ($receipt['details']['error'] ?? 'UnknownError'),
                );
            }
        }

        return $receipts;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(self::BASE_URL)
            ->acceptJson()
            ->asJson()
            ->withHeaders(['Accept-Encoding' => 'gzip, deflate'])
            ->when($this->accessToken, fn (PendingRequest $request, string $token) => $request->withToken($token))
            ->timeout(30)
            // Waits 1 s, then 2 s, then 4 s.
            ->retry(4, fn (int $attempt) => 1000 * 2 ** ($attempt - 1), fn (Throwable $exception) => self::isTemporary($exception));
    }

    private static function isTemporary(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        return $exception instanceof RequestException
            && ($exception->response->status() === 429 || $exception->response->serverError());
    }
}
