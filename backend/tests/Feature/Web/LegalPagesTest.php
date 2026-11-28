<?php

declare(strict_types=1);

/*
 * /terms, /privacy and /support: the pages the paywall and Settings link to,
 * and App Store Connect's Support URL. App Review opens them, so they must
 * load. Their text is a marked placeholder until it has been reviewed.
 */

beforeEach(function () {
    config(['headcanon.support_email' => 'help@headcanon.test']);
});

it('serves the Terms of Use', function () {
    $this->get('/terms')->assertOk()
        ->assertSee('<title>Terms of Use · Headcanon</title>', escape: false)
        ->assertSee('Headcanon Plus')
        ->assertSee('renews automatically every week')
        ->assertSee('Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.')
        ->assertSee('mailto:help@headcanon.test', escape: false);
});

it('serves the Privacy Policy', function () {
    $this->get('/privacy')->assertOk()
        ->assertSee('<title>Privacy Policy · Headcanon</title>', escape: false)
        ->assertSee('Sign in with Apple')
        ->assertSee('Delete account')
        ->assertSee('mailto:help@headcanon.test', escape: false);
});

it('serves the support page, with the support contact', function () {
    $this->get('/support')->assertOk()
        ->assertSee('<title>Help · Headcanon</title>', escape: false)
        ->assertSee('mailto:help@headcanon.test', escape: false)
        ->assertSee('Cancel Headcanon Plus');
});

it('marks the legal text as a placeholder until it has been reviewed', function (string $page) {
    $this->get($page)->assertSee('Placeholder text, not yet reviewed');
})->with(['/terms', '/privacy']);

it('says how to reach support even before a contact is configured', function () {
    config(['headcanon.support_email' => null]);

    $this->get('/support')->assertOk()->assertDontSee('mailto:', escape: false)->assertSee('Report episode');
});

it('sets no cookies on the pages', function (string $page) {
    $this->get($page)->assertCookieMissing(config('session.cookie'))->assertCookieMissing('XSRF-TOKEN');
})->with(['/terms', '/privacy', '/support']);
