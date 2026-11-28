<?php

declare(strict_types=1);

/*
 * GET /: Headcanon's home page on the web, for anyone who types the domain
 * in. It says what Headcanon is and sends people to the stores.
 */

beforeEach(function () {
    $this->withoutVite();
});

it('names Headcanon, links to both stores and carries the fan-fiction notice', function () {
    config([
        'headcanon.app_links.app_store_url' => 'https://apps.apple.com/app/id6740000001',
        'headcanon.app_links.play_store_url' => 'https://play.google.com/store/apps/details?id=com.example.headcanon',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Headcanon</title>', false)
        ->assertSee('<a class="card__cta" href="https://apps.apple.com/app/id6740000001">Download on the App Store</a>', false)
        ->assertSee('<a class="card__cta" href="https://play.google.com/store/apps/details?id=com.example.headcanon">Get it on Google Play</a>', false)
        ->assertSee('Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.')
        ->assertDontSee('Laravel');
});

it('leaves out a store button until its URL is set', function () {
    config([
        'headcanon.app_links.app_store_url' => null,
        'headcanon.app_links.play_store_url' => 'https://play.google.com/store/apps/details?id=com.example.headcanon',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Download on the App Store')
        ->assertSee('Get it on Google Play');
});

it('starts no session and sets no cookie', function () {
    $this->get('/')->assertOk()->assertCookieMissing(config('session.cookie'));
});
