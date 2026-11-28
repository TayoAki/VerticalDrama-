<?php

declare(strict_types=1);

namespace App\Integrations\Bunny;

use App\Domain\Catalogue\CutStatus;
use DateTimeInterface;

/**
 * Bunny Stream, which holds every Cut's video (ADR 0002). `HttpBunnyStream`
 * talks to Bunny; tests use `FakeBunnyStream`.
 */
interface BunnyStream
{
    /**
     * Creates an empty video in the library and returns its GUID.
     */
    public function createVideo(string $title): string;

    /**
     * Sends a video file's bytes to a video created with `createVideo`. Bunny
     * then encodes it and reports progress to the webhook.
     *
     * @param  resource  $file
     */
    public function upload(string $guid, $file): void;

    /**
     * The Cut status of a video already in the library, or null when the
     * library has no video with this GUID.
     */
    public function videoStatus(string $guid): ?CutStatus;

    /**
     * A token-signed HLS playlist URL that stops working at `$expiresAt`. The
     * token covers the video's whole directory, so its child playlists and
     * segments play too.
     */
    public function signedPlaylistUrl(string $guid, DateTimeInterface $expiresAt): string;

    /**
     * The video's thumbnail (one frame), with a token for that one file: it
     * opens nothing else of the video, so it may be shown for an Episode the
     * Viewer can't play.
     */
    public function thumbnailUrl(string $guid, DateTimeInterface $expiresAt): string;
}
