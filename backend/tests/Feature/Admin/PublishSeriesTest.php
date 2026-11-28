<?php

declare(strict_types=1);

use App\Filament\Resources\Series\Pages\CreateSeries;
use App\Filament\Resources\Series\Pages\EditSeries;
use App\Filament\Resources\Series\RelationManagers\EpisodesRelationManager;
use App\Models\Episode;
use App\Models\Series;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Staff create and publish Series in the admin CMS. What Viewers then see is
 * checked through the API, as the app would see it.
 */

beforeEach(function () {
    Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
    $this->actingAs(User::factory()->create());
});

/**
 * The Series cards in Discover, as a Viewer sees them.
 *
 * @return list<array<string, mixed>>
 */
function discoverCards(): array
{
    actingAsViewer();

    return collect(test()->getJson('/api/v1/discover')->assertOk()->json('sections'))
        ->flatMap(fn (array $section) => $section['series'])
        ->all();
}

it('lists every Series for Staff, with its Episodes on the edit page', function () {
    $series = Series::factory()->live()->create(['title' => 'Miss Malfoid']);
    Episode::factory()->for($series)->watchable()->create(['number' => 1, 'title' => 'Accident #1']);

    $this->get('/admin/series')->assertOk()->assertSee('Miss Malfoid');
    $this->get("/admin/series/{$series->id}/edit")->assertOk()->assertSee('Episodes');
    Livewire::test(EpisodesRelationManager::class, ['ownerRecord' => $series, 'pageClass' => EditSeries::class])
        ->assertSee('Accident #1');
});

it('lets Staff announce a Coming soon Series with a poster', function () {
    Livewire::test(CreateSeries::class)
        ->fillForm([
            'title' => 'Family Business',
            'slug' => 'family-business',
            'world' => 'Supernatural',
            'trope' => 'found_family',
            'synopsis' => 'Sam and Dean take in a stray hunter and learn family don’t end with blood.',
            'poster_path' => UploadedFile::fake()->image('family-business.jpg', 600, 900),
            'status' => 'coming_soon',
            'drops_at' => '2027-01-15 17:00:00',
            'free_episode_count' => 7,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $cards = discoverCards();
    expect($cards)->toHaveCount(1)
        ->and($cards[0])->toMatchArray([
            'slug' => 'family-business',
            'title' => 'Family Business',
            'world' => 'Supernatural',
            'trope' => 'found_family',
            'status' => 'coming_soon',
            'drops_at' => '2027-01-15T17:00:00.000000Z',
            'free_episode_count' => 7,
        ])
        ->and($cards[0]['poster_url'])->toStartWith('http://localhost/storage/posters/');
    Storage::disk('public')->assertExists(str($cards[0]['poster_url'])->after('/storage/')->toString());
});

it('refuses to publish a Series until Staff confirm every character is 18 or older', function () {
    Livewire::test(CreateSeries::class)
        ->fillForm([
            'title' => 'Miss Malfoid',
            'slug' => 'miss-malfoid',
            'world' => 'Harry Potter',
            'trope' => 'enemies_to_lovers',
            'synopsis' => 'She keeps falling into Harry Potter.',
            'status' => 'live',
            'adult_characters_confirmed' => false,
        ])
        ->call('create')
        ->assertHasFormErrors(['adult_characters_confirmed']);

    expect(discoverCards())->toBe([]);
});

it('publishes a Series once Staff confirm every character is 18 or older and disclose the AI-generated content', function () {
    $series = Series::factory()->comingSoon()->create(['slug' => 'miss-malfoid']);

    Livewire::test(EditSeries::class, ['record' => $series->getRouteKey()])
        ->fillForm(['status' => 'live', 'adult_characters_confirmed' => true, 'ai_generated_disclosed' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(discoverCards()[0]['status'])->toBe('live');
});

it('refuses to publish a Series until Staff tick that it includes AI-generated content', function () {
    $series = Series::factory()->comingSoon()->create(['slug' => 'miss-malfoid']);

    Livewire::test(EditSeries::class, ['record' => $series->getRouteKey()])
        ->fillForm(['status' => 'live', 'adult_characters_confirmed' => true, 'ai_generated_disclosed' => false])
        ->call('save')
        ->assertHasFormErrors(['ai_generated_disclosed']);

    expect(discoverCards()[0]['status'])->toBe('coming_soon');
});

it('lets Staff announce a Coming soon Series before ticking the AI-generated disclosure', function () {
    Livewire::test(CreateSeries::class)
        ->fillForm([
            'title' => 'Family Business',
            'slug' => 'family-business',
            'world' => 'Supernatural',
            'trope' => 'found_family',
            'synopsis' => 'The Winchesters take in a stray.',
            'status' => 'coming_soon',
            'ai_generated_disclosed' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(discoverCards()[0]['status'])->toBe('coming_soon');
});

it('remembers the AI-generated disclosure, and won’t let Staff untick it on a Live Series', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid']);

    Livewire::test(EditSeries::class, ['record' => $series->getRouteKey()])
        ->assertSchemaStateSet(['ai_generated_disclosed' => true])
        ->fillForm(['ai_generated_disclosed' => false])
        ->call('save')
        ->assertHasFormErrors(['ai_generated_disclosed']);

    expect(discoverCards()[0]['status'])->toBe('live');
});

it('keeps a Series Coming soon when Staff try to publish it without the confirmation', function () {
    $series = Series::factory()->comingSoon()->create(['slug' => 'miss-malfoid']);

    Livewire::test(EditSeries::class, ['record' => $series->getRouteKey()])
        ->fillForm(['status' => 'live', 'adult_characters_confirmed' => false])
        ->call('save')
        ->assertHasFormErrors(['adult_characters_confirmed']);

    expect(discoverCards()[0]['status'])->toBe('coming_soon');
});

it('remembers the confirmation, so a Live Series can be edited without ticking it again', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid', 'title' => 'Miss Malfoid']);

    Livewire::test(EditSeries::class, ['record' => $series->getRouteKey()])
        ->assertSchemaStateSet(['adult_characters_confirmed' => true])
        ->fillForm(['title' => 'Miss Malfoid: Eighth Year'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(discoverCards()[0])->toMatchArray(['title' => 'Miss Malfoid: Eighth Year', 'status' => 'live']);
});
