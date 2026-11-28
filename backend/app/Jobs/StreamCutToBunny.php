<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Catalogue\CutStatus;
use App\Integrations\Bunny\BunnyStream;
use App\Models\Cut;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Streams an uploaded Cut file from the uploads disk to its Bunny video, then
 * deletes the file. Bunny's webhook takes it from there.
 */
final class StreamCutToBunny implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 3600;

    public function __construct(
        public Cut $cut,
        public string $guid,
        public string $disk,
        public string $path,
    ) {}

    public function handle(BunnyStream $bunny): void
    {
        $file = Storage::disk($this->disk)->readStream($this->path);
        try {
            $bunny->upload($this->guid, $file);
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }

        Storage::disk($this->disk)->delete($this->path);
    }

    /**
     * After the last try, show the Cut as failed, unless Staff have replaced it meanwhile.
     */
    public function failed(Throwable $exception): void
    {
        $this->cut->refresh();
        if ($this->cut->bunny_video_id === $this->guid) {
            $this->cut->update(['status' => CutStatus::Failed, 'status_changed_at' => now()]);
        }
    }
}
