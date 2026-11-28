<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Integrations\Bunny\BunnyStream;
use App\Jobs\StreamCutToBunny;
use App\Models\Cut;
use App\Models\Episode;

/**
 * Gives an Episode a Cut from a file Staff uploaded. A new Bunny video is
 * created now; a queued job streams the file to it, and Bunny's webhook marks
 * the Cut ready once it is encoded.
 */
final readonly class UploadCut
{
    public function __construct(private BunnyStream $bunny) {}

    /**
     * @param  string  $path  the uploaded file, on the cut uploads disk
     */
    public function __invoke(Episode $episode, CutKind $kind, string $path): Cut
    {
        $guid = $this->bunny->createVideo(
            "{$episode->series->title} · EP {$episode->number} · ".ucfirst($kind->value),
        );

        $cut = $episode->cuts()->updateOrCreate(['kind' => $kind], [
            'bunny_video_id' => $guid,
            'status' => CutStatus::Processing,
            'status_changed_at' => now(),
        ]);

        StreamCutToBunny::dispatch($cut, $guid, config('headcanon.cut_uploads_disk'), $path)->afterCommit();

        return $cut;
    }
}
