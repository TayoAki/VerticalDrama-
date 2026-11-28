<?php

declare(strict_types=1);

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Filament\Resources\Series\Pages\EditSeries;
use App\Filament\Resources\Series\RelationManagers\EpisodesRelationManager;
use App\Models\Cut;
use App\Models\Episode;
use App\Models\Series;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Staff add Episodes to a Series and give each its Anime and Real Cut, either
 * by uploading the file (streamed to Bunny by a queued job) or by pasting the
 * ID of a video already in the Bunny library.
 */

/** The first bytes of an MP4 file. */
const MP4_BYTES = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08free";

beforeEach(function () {
    // No frozen clock here: Livewire deletes temporary uploads that look older than a day.
    Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $this->series = Series::factory()->live()->create(['slug' => 'miss-malfoid', 'title' => 'Miss Malfoid']);
});

function episodesTab(Series $series): Testable
{
    return Livewire::test(EpisodesRelationManager::class, ['ownerRecord' => $series, 'pageClass' => EditSeries::class]);
}

/**
 * The Series page's Episode list, as a Viewer without Plus sees it.
 *
 * @return list<array<string, mixed>>
 */
function episodesOnSeriesPage(): array
{
    actingAsViewer();

    return test()->getJson('/api/v1/series/miss-malfoid')->assertOk()->json('episodes');
}

it('uploads an Episode’s Cut to Bunny, and the Episode plays once Bunny has encoded it', function () {
    episodesTab($this->series)
        ->callAction(TestAction::make(CreateAction::class)->table(), data: [
            'number' => 1,
            'title' => 'Accident #1',
            'cliffhanger_at_seconds' => 55,
            'drops_at' => now()->subHour()->format('Y-m-d H:i'),
            'cuts' => [
                'anime' => ['source' => 'upload', 'file' => UploadedFile::fake()->createWithContent('accident-1-anime.mp4', MP4_BYTES)->mimeType('video/mp4')],
                'real' => ['source' => 'none'],
            ],
        ])
        ->assertHasNoFormErrors();

    expect(bunny()->createdVideos())->toHaveCount(1);
    $guid = array_key_first(bunny()->createdVideos());
    expect(bunny()->createdVideos()[$guid])->toBe('Miss Malfoid · EP 1 · Anime')
        ->and(bunny()->uploadedTo($guid))->toBe(MP4_BYTES)
        ->and(Storage::disk('local')->allFiles())->toBe([]);

    $episode = episodesOnSeriesPage()[0];
    expect($episode)->toMatchArray(['number' => 1, 'title' => 'Accident #1', 'access' => 'unavailable']);

    // Bunny's webhook later reports the video encoded.
    config(['services.bunny_stream.readonly_api_key' => 'test-readonly-api-key']);
    $body = json_encode(['VideoLibraryId' => 1, 'VideoGuid' => $guid, 'Status' => 3, 'EventId' => 'e-1', 'Timestamp' => now()->addMinute()->toIso8601ZuluString(), 'IsLiveStreamWebhook' => false]);
    $this->call('POST', '/api/v1/webhooks/bunny', server: [
        'HTTP_X_BUNNYSTREAM_SIGNATURE_VERSION' => 'v1',
        'HTTP_X_BUNNYSTREAM_SIGNATURE_ALGORITHM' => 'hmac-sha256',
        'HTTP_X_BUNNYSTREAM_SIGNATURE' => hash_hmac('sha256', $body, 'test-readonly-api-key'),
    ], content: $body)->assertNoContent();

    expect(episodesOnSeriesPage()[0]['access'])->toBe('granted');
});

it('links a Cut to a video already in the Bunny library', function () {
    bunny()->addVideo('b2c3d4e5-0000-4000-8000-123456789abc', CutStatus::Ready);

    episodesTab($this->series)
        ->callAction(TestAction::make(CreateAction::class)->table(), data: [
            'number' => 1,
            'title' => 'Accident #1',
            'cliffhanger_at_seconds' => 55,
            'drops_at' => now()->subHour()->format('Y-m-d H:i'),
            'cuts' => [
                'anime' => ['source' => 'none'],
                'real' => ['source' => 'paste', 'guid' => 'b2c3d4e5-0000-4000-8000-123456789abc'],
            ],
        ])
        ->assertHasNoFormErrors();

    expect(bunny()->createdVideos())->toBe([])
        ->and(episodesOnSeriesPage()[0]['access'])->toBe('granted');
});

it('refuses a video ID the Bunny library does not have', function () {
    episodesTab($this->series)
        ->callAction(TestAction::make(CreateAction::class)->table(), data: [
            'number' => 1,
            'title' => 'Accident #1',
            'cliffhanger_at_seconds' => 55,
            'drops_at' => now()->subHour()->format('Y-m-d H:i'),
            'cuts' => [
                'anime' => ['source' => 'paste', 'guid' => 'c3d4e5f6-0000-4000-8000-123456789abc'],
                'real' => ['source' => 'none'],
            ],
        ])
        ->assertNotified('Bunny has no video c3d4e5f6-0000-4000-8000-123456789abc');

    expect(episodesOnSeriesPage())->toBe([]);
});

it('keeps an Episode’s Cuts when Staff edit its details', function () {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1, 'title' => 'Accident']);

    episodesTab($this->series)
        ->callAction(TestAction::make(EditAction::class)->table($episode), data: [
            'title' => 'Accident #1',
        ])
        ->assertHasNoFormErrors();

    expect(episodesOnSeriesPage()[0])->toMatchArray(['title' => 'Accident #1', 'access' => 'granted']);
});

it('replaces a Cut with a new upload, which waits for Bunny to encode it', function () {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1]);

    episodesTab($this->series)
        ->callAction(TestAction::make(EditAction::class)->table($episode), data: [
            'cuts' => [
                'anime' => ['source' => 'upload', 'file' => UploadedFile::fake()->createWithContent('take-2.mp4', MP4_BYTES)->mimeType('video/mp4')],
            ],
        ])
        ->assertHasNoFormErrors();

    expect(bunny()->createdVideos())->toHaveCount(1)
        ->and(episodesOnSeriesPage()[0]['access'])->toBe('unavailable');
});

it('shows the Cut as failed when Bunny refuses the upload', function () {
    $episode = Episode::factory()->for($this->series)->create(['number' => 1]);
    bunny()->refuseUploads();

    // The queue runs jobs inline in tests, so the job's failure surfaces here.
    expect(fn () => episodesTab($this->series)->callAction(TestAction::make(EditAction::class)->table($episode), data: [
        'cuts' => ['anime' => ['source' => 'upload', 'file' => UploadedFile::fake()->createWithContent('ep1.mp4', MP4_BYTES)->mimeType('video/mp4')]],
    ]))->toThrow(RuntimeException::class, 'Bunny refused the upload.');

    episodesTab($this->series)->assertTableColumnStateSet('anime_status', 'Failed', $episode);
});

it('lists each Episode with its Cuts’ encoding status', function () {
    $episode = Episode::factory()->for($this->series)->create(['number' => 1, 'title' => 'Accident #1']);
    Cut::factory()->for($episode)->create(['kind' => CutKind::Anime, 'status' => CutStatus::Ready]);
    Cut::factory()->for($episode)->create(['kind' => CutKind::Real, 'status' => CutStatus::Failed]);

    episodesTab($this->series)
        ->assertCanSeeTableRecords([$episode])
        ->assertTableColumnStateSet('anime_status', 'Ready', $episode)
        ->assertTableColumnStateSet('real_status', 'Failed', $episode);
});
