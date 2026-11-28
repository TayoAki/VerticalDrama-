<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Viewer;

it('returns the Viewer that the bearer token belongs to', function () {
    $registration = $this->postJson('/api/v1/viewers', [
        'install_id' => '6ba7b810-9dad-41d1-80b4-00c04fd430c8',
        'platform' => 'android',
    ]);

    $this->withToken($registration->json('token'))
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('viewer.id', $registration->json('viewer.id'))
        ->assertJsonPath('viewer.preferred_cut', 'anime');
});

it('reports Plus while its expiry is in the future', function () {
    $this->travelTo('2026-12-01 12:00:00');
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek(), willRenew: true)->create());

    $this->getJson('/api/v1/me')->assertJson([
        'viewer' => [
            'has_plus' => true,
            'plus_expires_at' => '2026-12-08T12:00:00.000000Z',
            'plus_will_renew' => true,
        ],
    ]);
});

it('stops reporting Plus once it has expired', function () {
    $this->travelTo('2026-12-01 12:00:00');
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek(), willRenew: false)->create());

    $this->travelTo('2026-12-08 12:00:01');

    $this->getJson('/api/v1/me')->assertJson([
        'viewer' => [
            'has_plus' => false,
            'plus_expires_at' => '2026-12-08T12:00:00.000000Z',
            'plus_will_renew' => false,
        ],
    ]);
});

it('reports a Viewer linked to Sign in with Apple as signed in', function () {
    actingAsViewer(Viewer::factory()->signedInWithApple()->create());

    $this->getJson('/api/v1/me')->assertJsonPath('viewer.signed_in', true);
});

it('requires a Viewer token', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

it('rejects a token that does not exist', function () {
    $this->withToken('1|not-a-real-token')
        ->getJson('/api/v1/me')
        ->assertUnauthorized();
});

it('does not treat Staff signed in to the admin as a Viewer', function () {
    $this->actingAs(User::factory()->create());

    $this->getJson('/api/v1/me')->assertUnauthorized();
});
