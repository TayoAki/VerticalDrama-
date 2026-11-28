<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Integrations\Bunny\BunnyStream;
use App\Models\Cut;
use App\Models\Episode;

/**
 * Gives an Episode a Cut that is a video already in the Bunny library. Its
 * status is read from Bunny, since an encoded video sends no more webhooks.
 */
final readonly class LinkCut
{
    public function __construct(private BunnyStream $bunny) {}

    /**
     * @throws UnknownBunnyVideo when the library has no video with this GUID
     */
    public function __invoke(Episode $episode, CutKind $kind, string $guid): Cut
    {
        $status = $this->bunny->videoStatus($guid) ?? throw new UnknownBunnyVideo($guid);

        return $episode->cuts()->updateOrCreate(['kind' => $kind], [
            'bunny_video_id' => $guid,
            'status' => $status,
            'status_changed_at' => now(),
        ]);
    }
}
