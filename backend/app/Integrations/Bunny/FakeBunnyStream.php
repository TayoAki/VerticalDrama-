<?php

declare(strict_types=1);

namespace App\Integrations\Bunny;

use App\Domain\Catalogue\CutStatus;
use DateTimeInterface;
use RuntimeException;

/**
 * An in-memory Bunny Stream library for tests. Created videos start out
 * processing; `addVideo()` puts an existing video in the library.
 */
final class FakeBunnyStream implements BunnyStream
{
    /** @var array<string, CutStatus> */
    private array $statuses = [];

    /** @var array<string, string> */
    private array $titles = [];

    /** @var array<string, string> */
    private array $uploads = [];

    private bool $refusesUploads = false;

    public function addVideo(string $guid, CutStatus $status): void
    {
        $this->statuses[$guid] = $status;
    }

    public function createVideo(string $title): string
    {
        $guid = sprintf('00000000-0000-4000-8000-%012d', count($this->titles) + 1);
        $this->titles[$guid] = $title;
        $this->statuses[$guid] = CutStatus::Processing;

        return $guid;
    }

    public function upload(string $guid, $file): void
    {
        if ($this->refusesUploads) {
            throw new RuntimeException('Bunny refused the upload.');
        }
        $this->uploads[$guid] = (string) stream_get_contents($file);
    }

    /** Makes every later upload fail, as an outage or a revoked API key would. */
    public function refuseUploads(): void
    {
        $this->refusesUploads = true;
    }

    public function videoStatus(string $guid): ?CutStatus
    {
        return $this->statuses[$guid] ?? null;
    }

    public function signedPlaylistUrl(string $guid, DateTimeInterface $expiresAt): string
    {
        return "https://bunny.test/{$guid}/playlist.m3u8?expires={$expiresAt->getTimestamp()}";
    }

    public function thumbnailUrl(string $guid, DateTimeInterface $expiresAt): string
    {
        return "https://bunny.test/{$guid}/thumbnail.jpg?expires={$expiresAt->getTimestamp()}";
    }

    /**
     * The videos created so far, as GUID => title.
     *
     * @return array<string, string>
     */
    public function createdVideos(): array
    {
        return $this->titles;
    }

    /** The bytes uploaded to a video, or null if nothing was. */
    public function uploadedTo(string $guid): ?string
    {
        return $this->uploads[$guid] ?? null;
    }
}
