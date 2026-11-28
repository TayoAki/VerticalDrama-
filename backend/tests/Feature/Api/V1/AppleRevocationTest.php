<?php

declare(strict_types=1);

/*
 * Apple's account-deletion guidance: an app with Sign in with Apple revokes
 * the person's tokens when they delete their account. POST /auth/apple
 * exchanges the authorization code the app sends for a refresh token, and
 * DELETE /me revokes it. Without the Sign in with Apple key in the env, both
 * steps are skipped and nothing else changes.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

/**
 * Registers a new install, and signs it in with Apple as `$sub`, sending the
 * authorization code Apple's sheet gave the app (or none).
 *
 * @return array{id: string, token: string}
 */
function signedInWithAppleCode(string $sub, ?string $authorizationCode): array
{
    $install = withViewerToken(null)
        ->postJson('/api/v1/viewers', ['install_id' => fake()->uuid(), 'platform' => 'ios'])
        ->assertCreated();

    $signedIn = withViewerToken($install->json('token'))->postJson('/api/v1/auth/apple', array_filter([
        'identity_token' => appleId()->tokenFor($sub),
        'authorization_code' => $authorizationCode,
    ]))->assertOk();

    return ['id' => $signedIn->json('viewer.id'), 'token' => $signedIn->json('token')];
}

it('revokes the Apple sign-in when the account is deleted', function () {
    $code = appleId()->authorizationCodeFor('001234.abcdef');
    $phone = signedInWithAppleCode('001234.abcdef', $code);
    expect(appleId()->revoked())->toBe([]);

    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();

    expect(appleId()->revoked())->toBe([appleId()->refreshTokenFor($code)]);
});

it('revokes the latest sign-in of a person who signed in on two phones', function () {
    signedInWithAppleCode('001234.abcdef', appleId()->authorizationCodeFor('001234.abcdef'));
    $latest = appleId()->authorizationCodeFor('001234.abcdef');
    $secondPhone = signedInWithAppleCode('001234.abcdef', $latest);

    withViewerToken($secondPhone['token'])->deleteJson('/api/v1/me')->assertNoContent();

    expect(appleId()->revoked())->toBe([appleId()->refreshTokenFor($latest)]);
});

it('has nothing to revoke when the app sent no authorization code', function () {
    $phone = signedInWithAppleCode('001234.abcdef', null);

    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();

    expect(appleId()->revoked())->toBe([]);
});

it('signs in and deletes as before while the Sign in with Apple key isn’t configured', function () {
    appleId()->withoutSignInKey();
    $phone = signedInWithAppleCode('001234.abcdef', appleId()->authorizationCodeFor('001234.abcdef'));

    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();

    expect(appleId()->revoked())->toBe([]);
    withViewerToken($phone['token'])->getJson('/api/v1/me')->assertUnauthorized();
});

it('still signs in when Apple won’t exchange the code, and still deletes when it won’t revoke', function () {
    appleId()->refuseTokenRequests();
    $phone = signedInWithAppleCode('001234.abcdef', 'an-expired-code');

    withViewerToken($phone['token'])->getJson('/api/v1/me')->assertJsonPath('viewer.signed_in', true);
    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();
    withViewerToken($phone['token'])->getJson('/api/v1/me')->assertUnauthorized();
});

it('deletes the account even when Apple can’t revoke the sign-in', function () {
    $phone = signedInWithAppleCode('001234.abcdef', appleId()->authorizationCodeFor('001234.abcdef'));
    appleId()->refuseTokenRequests();

    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();

    withViewerToken($phone['token'])->getJson('/api/v1/me')->assertUnauthorized();
    expect(appleId()->revoked())->toBe([]);
});
