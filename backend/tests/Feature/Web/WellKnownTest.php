<?php

declare(strict_types=1);

/*
 * The files iOS and Android fetch to let the app open Headcanon links
 * (/s/{slug}/e/{number}): built from the app's store identifiers in the env.
 */

it('lets the iOS app open every Episode link', function () {
    config([
        'headcanon.app_links.apple_team_id' => 'ABCDE12345',
        'headcanon.app_links.ios_bundle_id' => 'com.example.headcanon',
    ]);

    $response = $this->get('/.well-known/apple-app-site-association');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertExactJson([
            'applinks' => [
                'details' => [
                    [
                        'appIDs' => ['ABCDE12345.com.example.headcanon'],
                        'components' => [['/' => '/s/*', 'comment' => 'Episode links: /s/{slug}/e/{number}']],
                    ],
                ],
            ],
        ]);
    // Apple's CDN wants the paths as written, and never follows a redirect.
    expect($response->getContent())->toContain('"/s/*"');
});

it('serves the same apple-app-site-association on the app link host', function () {
    config([
        'headcanon.app_links.apple_team_id' => 'ABCDE12345',
        'headcanon.app_links.ios_bundle_id' => 'com.example.headcanon',
        'headcanon.app_links.cta_host' => 'open.example.com',
    ]);

    $this->get('https://open.example.com/.well-known/apple-app-site-association')
        ->assertOk()
        ->assertJsonPath('applinks.details.0.appIDs', ['ABCDE12345.com.example.headcanon'])
        ->assertJsonPath('applinks.details.0.components.0./', '/s/*');
});

it('has no apple-app-site-association until the Apple Team ID is set', function () {
    config(['headcanon.app_links.apple_team_id' => null]);

    $this->get('/.well-known/apple-app-site-association')->assertNotFound();
});

it('lets the Android app open Headcanon links when signed with any listed certificate', function () {
    config([
        'headcanon.app_links.android_package' => 'com.example.headcanon',
        'headcanon.app_links.android_sha256_cert_fingerprints' => ' 14:6d:e9:83 , 0A:1B:2C:3D,',
    ]);

    $response = $this->get('/.well-known/assetlinks.json');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertExactJson([
            [
                'relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => [
                    'namespace' => 'android_app',
                    'package_name' => 'com.example.headcanon',
                    'sha256_cert_fingerprints' => ['14:6D:E9:83', '0A:1B:2C:3D'],
                ],
            ],
        ]);
});

it('has no assetlinks.json until a signing certificate fingerprint is set', function () {
    config(['headcanon.app_links.android_sha256_cert_fingerprints' => '']);

    $this->get('/.well-known/assetlinks.json')->assertNotFound();
});

it('serves both files without starting a session', function () {
    config([
        'headcanon.app_links.apple_team_id' => 'ABCDE12345',
        'headcanon.app_links.android_sha256_cert_fingerprints' => '14:6D:E9:83',
    ]);

    $this->get('/.well-known/apple-app-site-association')->assertOk()->assertCookieMissing(config('session.cookie'));
    $this->get('/.well-known/assetlinks.json')->assertOk()->assertCookieMissing(config('session.cookie'));
});
