<?php

declare(strict_types=1);

namespace App\Integrations\Bunny;

use App\Domain\Catalogue\CutStatus;
use DateTimeInterface;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Bunny Stream over its HTTP API (https://video.bunnycdn.com), with CDN URLs
 * signed by the pull zone's token authentication key.
 */
final readonly class HttpBunnyStream implements BunnyStream
{
    private const string API = 'https://video.bunnycdn.com';

    /** Seconds a single upload may take; episodes are short, but connections can be slow. */
    private const int UPLOAD_TIMEOUT = 3600;

    public function __construct(
        private string $libraryId,
        private string $apiKey,
        private string $cdnHost,
        private string $tokenKey,
    ) {}

    public function createVideo(string $title): string
    {
        return $this->api()
            ->post("library/{$this->libraryId}/videos", ['title' => $title])
            ->throw()
            ->json('guid');
    }

    public function upload(string $guid, $file): void
    {
        $this->api()
            ->timeout(self::UPLOAD_TIMEOUT)
            ->withBody(Utils::streamFor($file), 'application/octet-stream')
            ->put("library/{$this->libraryId}/videos/{$guid}")
            ->throw();
    }

    public function videoStatus(string $guid): ?CutStatus
    {
        $response = $this->api()->get("library/{$this->libraryId}/videos/{$guid}");
        if ($response->notFound()) {
            return null;
        }
        $video = $response->throw()->json();

        // The Get Video API numbers statuses differently from the webhook:
        // 0 Created, 1 Uploaded, 2 Processing, 3 Transcoding, 4 Finished, 5 Error, 6 UploadFailed.
        return match (true) {
            $video['status'] === 4 => CutStatus::Ready,
            in_array($video['status'], [5, 6], true) => CutStatus::Failed,
            // While transcoding, the video plays once its first resolution is done.
            $video['status'] === 3 && filled($video['availableResolutions'] ?? null) => CutStatus::Ready,
            default => CutStatus::Processing,
        };
    }

    public function signedPlaylistUrl(string $guid, DateTimeInterface $expiresAt): string
    {
        return $this->signedUrl($guid, 'playlist.m3u8', $expiresAt);
    }

    public function thumbnailUrl(string $guid, DateTimeInterface $expiresAt): string
    {
        $path = "/{$guid}/thumbnail.jpg";
        $expires = $expiresAt->getTimestamp();

        // A token for this one path: no token_path, so Bunny checks it against the path it's used on.
        return "https://{$this->cdnHost}{$path}?token={$this->token($path.$expires)}&expires={$expires}";
    }

    /**
     * A URL to one file of a video, carrying a directory token for `/{guid}/`.
     *
     * Ported from Bunny's reference implementation, `sign_bcdn_url()` in
     * https://github.com/BunnyWay/BunnyCDN.TokenAuthentication/blob/844578a34b1d98fd2b43bda49a7e8ab4bd8ef35b/php/url_signing.php
     * with is_directory = true and path_allowed = "/{guid}/", and no IP,
     * country, referer or speed limits. The token sits in the path rather than
     * the query, so the relative child playlists and segments inherit it.
     */
    private function signedUrl(string $guid, string $file, DateTimeInterface $expiresAt): string
    {
        $tokenPath = "/{$guid}/";
        $expires = $expiresAt->getTimestamp();

        // Signed parameters, sorted by key, as raw `k=v` pairs; the URL carries them rawurlencoded.
        $signingData = "token_path={$tokenPath}";
        $urlData = 'token_path='.rawurlencode($tokenPath);

        $token = $this->token($tokenPath.$expires.$signingData);

        return "https://{$this->cdnHost}/bcdn_token={$token}&{$urlData}&expires={$expires}/{$guid}/{$file}";
    }

    /**
     * The reference implementation's token for a signature message (the
     * signed path, the expiry, then any signed parameters):
     * `HS256-` and the URL-safe, unpadded base64 of its HMAC-SHA256.
     */
    private function token(string $message): string
    {
        $digest = hash_hmac('sha256', $message, $this->tokenKey, true);

        return 'HS256-'.rtrim(strtr(base64_encode($digest), '+/', '-_'), '=');
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl(self::API)
            ->withHeaders(['AccessKey' => $this->apiKey])
            ->acceptJson();
    }
}
