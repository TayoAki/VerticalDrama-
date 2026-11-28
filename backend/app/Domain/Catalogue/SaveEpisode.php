<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Models\Episode;
use App\Models\Series;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates one of a Series' Episodes from the CMS, with any new
 * Cut Staff gave it: an uploaded file (`UploadCut`) or the GUID of a video
 * already in Bunny (`LinkCut`). A Cut Staff didn't touch stays as it is. It
 * all saves together or not at all, so an unknown GUID leaves nothing half
 * saved.
 */
final readonly class SaveEpisode
{
    public function __construct(private UploadCut $uploadCut, private LinkCut $linkCut) {}

    /**
     * @param  array<string, mixed>  $attributes  the Episode's own fields
     * @param  array<string, string>  $uploads  each uploaded file's path on the cut uploads disk, by Cut kind
     * @param  array<string, string>  $bunnyVideoIds  each pasted Bunny video GUID, by Cut kind
     *
     * @throws UnknownBunnyVideo when the library has no video with a pasted GUID
     */
    public function __invoke(Series $series, Episode $episode, array $attributes, array $uploads = [], array $bunnyVideoIds = []): Episode
    {
        return DB::transaction(function () use ($series, $episode, $attributes, $uploads, $bunnyVideoIds) {
            $episode->fill($attributes);
            $series->episodes()->save($episode);

            foreach (CutKind::cases() as $kind) {
                if (isset($uploads[$kind->value])) {
                    ($this->uploadCut)($episode, $kind, $uploads[$kind->value]);
                } elseif (isset($bunnyVideoIds[$kind->value])) {
                    ($this->linkCut)($episode, $kind, $bunnyVideoIds[$kind->value]);
                }
            }

            return $episode;
        });
    }
}
