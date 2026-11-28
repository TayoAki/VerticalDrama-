<?php

declare(strict_types=1);

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Models\Cut;
use App\Models\Episode;
use App\Models\Series;

/*
 * GET /s/{slug}/e/{number}: the web landing page that shorts and Meta ads link
 * to. It asks Episode access for an anonymous visitor: a Free episode plays up
 * to its Cliffhanger, a Locked one shows only the Series poster, and both end
 * on the "Continue watching" card that hands the visitor to the app.
 */

const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 19_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/19.1 Mobile/15E148 Safari/604.1';
const ANDROID_PHONE = 'Mozilla/5.0 (Linux; Android 16; Pixel 10) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36';
const DESKTOP = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36';

beforeEach(function () {
    // The page's CSS and JS come from the Vite build, which tests don't run.
    $this->withoutVite();
    $this->travelTo('2026-12-01 12:00:00');
    config([
        'headcanon.app_links.app_store_url' => 'https://apps.apple.com/app/id6740000001',
        'headcanon.app_links.play_store_url' => 'https://play.google.com/store/apps/details?id=com.example.headcanon',
        'headcanon.app_links.android_package' => 'com.example.headcanon',
        'services.meta.pixel_id' => null,
    ]);
});

/**
 * Miss Malfoid, Live, with Free episodes up to 7.
 *
 * @param  array<string, mixed>  $attributes
 */
function missMalfoidOnTheWeb(array $attributes = []): Series
{
    return Series::factory()->live()->create([
        'slug' => 'miss-malfoid',
        'title' => 'Miss Malfoid',
        'world' => 'Harry Potter',
        'trope' => 'enemies_to_lovers',
        'synopsis' => 'Eighth year at Hogwarts, and she keeps falling into Harry Potter’s arms.',
        'poster_path' => 'posters/miss-malfoid.jpg',
        'free_episode_count' => 7,
        ...$attributes,
    ]);
}

/**
 * A dropped Episode of the Series with a ready Anime Cut whose Bunny video is `guid-{number}`.
 *
 * @param  array<string, mixed>  $attributes
 */
function landingEpisode(Series $series, int $number, array $attributes = []): Episode
{
    return Episode::factory()->for($series)
        ->has(Cut::factory()->state(['kind' => CutKind::Anime, 'bunny_video_id' => "guid-{$number}"]))
        ->create(['number' => $number, 'title' => "Episode {$number}", 'cliffhanger_at_seconds' => 53, ...$attributes]);
}

it('plays a Free episode from a signed playlist and stops it at the Cliffhanger', function () {
    landingEpisode(missMalfoidOnTheWeb(), 1, ['title' => 'The Sorting', 'cliffhanger_at_seconds' => 53]);

    $response = $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE]);

    // The fake signs like Bunny would: valid for 6 hours, until 2026-12-01 18:00:00 UTC.
    $response->assertOk()
        ->assertSee('data-src="https://bunny.test/guid-1/playlist.m3u8?expires=1796148000"', false)
        ->assertSee('data-cliffhanger="53"', false)
        ->assertSee('Miss Malfoid')
        ->assertSee('EP 1 · The Sorting')
        ->assertSee('Continue watching');
});

it('plays the Anime Cut, the one a new Viewer starts with', function () {
    $series = missMalfoidOnTheWeb();
    Episode::factory()->for($series)
        ->has(Cut::factory()->state(['kind' => CutKind::Real, 'bunny_video_id' => 'guid-real']))
        ->has(Cut::factory()->state(['kind' => CutKind::Anime, 'bunny_video_id' => 'guid-anime']))
        ->create(['number' => 2]);

    $this->get('/s/miss-malfoid/e/2', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertSee('https://bunny.test/guid-anime/playlist.m3u8', false)
        ->assertDontSee('guid-real');
});

it('shows a Locked episode as the Series poster and the card, with no Bunny URL at all', function () {
    landingEpisode(missMalfoidOnTheWeb(), 8, ['title' => 'The Kiss']);

    $response = $this->get('/s/miss-malfoid/e/8', ['User-Agent' => IPHONE]);

    $response->assertOk()
        ->assertSee('EP 8 · The Kiss')
        ->assertSee('src="http://localhost/storage/posters/miss-malfoid.jpg"', false)
        ->assertSee('Continue watching')
        ->assertDontSee('<video', false)
        ->assertDontSee('bunny.test')
        ->assertDontSee('guid-8');
});

it('answers 404 for an Episode nobody can watch', function (Closure $arrange, string $path) {
    $arrange();

    $this->get($path, ['User-Agent' => IPHONE])->assertNotFound();
})->with([
    'unknown Series' => [fn () => landingEpisode(missMalfoidOnTheWeb(), 1), '/s/miss-malfeasance/e/1'],
    'unknown Episode' => [fn () => landingEpisode(missMalfoidOnTheWeb(), 1), '/s/miss-malfoid/e/2'],
    'before its Drop' => [fn () => landingEpisode(missMalfoidOnTheWeb(), 1, ['drops_at' => '2026-12-02 17:00:00']), '/s/miss-malfoid/e/1'],
    'Series Coming soon' => [fn () => landingEpisode(missMalfoidOnTheWeb(['status' => 'coming_soon']), 1), '/s/miss-malfoid/e/1'],
    'taken down' => [fn () => landingEpisode(missMalfoidOnTheWeb(), 1, ['taken_down_at' => '2026-11-30 09:00:00']), '/s/miss-malfoid/e/1'],
    'no Cut ready' => [
        fn () => Episode::factory()->for(missMalfoidOnTheWeb())->withCut(CutKind::Anime, CutStatus::Processing)->create(['number' => 1]),
        '/s/miss-malfoid/e/1',
    ],
]);

it('previews in shares and ads with the Series poster', function () {
    landingEpisode(missMalfoidOnTheWeb(), 1, ['title' => 'The Sorting']);

    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertSee('<meta property="og:title" content="Miss Malfoid · EP 1: The Sorting">', false)
        ->assertSee('<meta property="og:description" content="Eighth year at Hogwarts, and she keeps falling into Harry Potter’s arms.">', false)
        ->assertSee('<meta property="og:image" content="http://localhost/storage/posters/miss-malfoid.jpg">', false)
        ->assertSee('<meta property="og:url" content="http://localhost/s/miss-malfoid/e/1">', false)
        ->assertSee('<meta property="og:type" content="video.episode">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
});

it('carries the fan-fiction notice', function () {
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertSee('Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.');
});

it('sends an iPhone to the App Store, and lets Safari open the Episode in the app when it’s installed', function () {
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertSee('href="https://apps.apple.com/app/id6740000001"', false)
        ->assertSee('<meta name="apple-itunes-app" content="app-id=6740000001, app-argument=http://localhost/s/miss-malfoid/e/1">', false)
        ->assertDontSee('<svg', false);
});

it('sends an iPhone to the Episode on the app link host, which opens the app when it’s installed', function () {
    // Safari opens a universal link in the app only when it points at another domain.
    config(['headcanon.app_links.cta_host' => 'open.example.com']);
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertSee('<a class="card__cta" href="https://open.example.com/s/miss-malfoid/e/1" data-cta>Watch in the app</a>', false)
        ->assertDontSee('href="https://apps.apple.com', false);
    // Android keeps its intent, and the Smart App Banner stays.
    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => ANDROID_PHONE])->assertSee('href="intent://s/miss-malfoid/e/1#Intent;', false);
    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])->assertSee('<meta name="apple-itunes-app"', false);
});

it('sends a visitor who reaches the app link host to the store, because only a phone without the app gets there', function (string $userAgent, string $store) {
    config(['headcanon.app_links.cta_host' => 'open.example.com']);
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('https://open.example.com/s/miss-malfoid/e/1', ['User-Agent' => $userAgent])
        ->assertRedirect($store)
        ->assertCookieMissing(config('session.cookie'));
})->with([
    'an iPhone' => [IPHONE, 'https://apps.apple.com/app/id6740000001'],
    'an Android phone' => [ANDROID_PHONE, 'https://play.google.com/store/apps/details?id=com.example.headcanon'],
    'a desktop, to the landing page' => [DESKTOP, 'http://localhost/s/miss-malfoid/e/1'],
]);

it('sends a visitor on the app link host to the landing page while the store page isn’t set', function () {
    config(['headcanon.app_links.cta_host' => 'open.example.com', 'headcanon.app_links.app_store_url' => null]);
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('https://open.example.com/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertRedirect('http://localhost/s/miss-malfoid/e/1');
});

it('opens the Episode in the Android app, or the Play Store without it', function () {
    landingEpisode(missMalfoidOnTheWeb(), 3);

    $this->get('/s/miss-malfoid/e/3', ['User-Agent' => ANDROID_PHONE])
        ->assertOk()
        ->assertSee(
            'href="intent://s/miss-malfoid/e/3#Intent;scheme=headcanon;package=com.example.headcanon;'
            .'S.browser_fallback_url=https%3A%2F%2Fplay.google.com%2Fstore%2Fapps%2Fdetails%3Fid%3Dcom.example.headcanon;end"',
            false,
        )
        ->assertDontSee('<svg', false);
});

it('links to the Episode itself while the store pages aren’t set', function () {
    config(['headcanon.app_links.app_store_url' => null, 'headcanon.app_links.play_store_url' => null]);
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertSee('href="http://localhost/s/miss-malfoid/e/1"', false)
        ->assertDontSee('apple-itunes-app');
    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => ANDROID_PHONE])
        ->assertOk()
        ->assertSee('href="intent://s/miss-malfoid/e/1#Intent;scheme=headcanon;package=com.example.headcanon;end"', false);
});

it('shows desktop visitors a QR code of the Episode link instead of a store button', function () {
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $response = $this->get('/s/miss-malfoid/e/1', ['User-Agent' => DESKTOP]);

    $response->assertOk()
        ->assertSee('<figure class="qr" role="img" aria-label="QR code for http://localhost/s/miss-malfoid/e/1">', false)
        ->assertSee('<svg', false)
        ->assertSee('Scan with your phone’s camera to keep watching.')
        ->assertDontSee('apps.apple.com')
        ->assertDontSee('intent://');
});

it('loads the Meta Pixel when its id is set', function () {
    config(['services.meta.pixel_id' => '1234567890']);
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertSee('https://connect.facebook.net/en_US/fbevents.js', false)
        ->assertSee("fbq('init', '1234567890');", false)
        ->assertSee("fbq('track', 'PageView');", false)
        ->assertSee('https://www.facebook.com/tr?id=1234567890&amp;ev=PageView&amp;noscript=1', false);
});

it('loads no Meta Pixel without an id', function () {
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertDontSee('fbevents.js')
        ->assertDontSee('fbq(', false)
        ->assertDontSee('facebook.com/tr');
});

it('starts no session for ad traffic', function () {
    landingEpisode(missMalfoidOnTheWeb(), 1);

    $this->get('/s/miss-malfoid/e/1', ['User-Agent' => IPHONE])
        ->assertOk()
        ->assertCookieMissing(config('session.cookie'))
        ->assertHeader('Vary', 'User-Agent');
});
