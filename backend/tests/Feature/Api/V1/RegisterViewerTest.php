<?php

declare(strict_types=1);

it('registers a new install as an anonymous Viewer with a token', function () {
    $response = $this->postJson('/api/v1/viewers', [
        'install_id' => '0f8fad5b-d9cb-469f-a165-70867728950e',
        'platform' => 'ios',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['viewer' => ['id'], 'token'])
        ->assertJson([
            'viewer' => [
                'preferred_cut' => 'anime',
                'has_plus' => false,
                'plus_expires_at' => null,
                'plus_will_renew' => false,
                'signed_in' => false,
            ],
        ]);
    expect($response->json('token'))->toBeString()->not->toBeEmpty();
});

it('returns the same Viewer with a new token when the same install registers again', function () {
    $install = ['install_id' => '0f8fad5b-d9cb-469f-a165-70867728950e', 'platform' => 'ios'];

    $first = $this->postJson('/api/v1/viewers', $install)->assertCreated();
    $again = $this->postJson('/api/v1/viewers', $install)->assertCreated();

    expect($again->json('viewer.id'))->toBe($first->json('viewer.id'))
        ->and($again->json('token'))->not->toBe($first->json('token'));
    $this->withToken($again->json('token'))
        ->getJson('/api/v1/me')
        ->assertJsonPath('viewer.id', $first->json('viewer.id'));
});

it('rejects a registration without a valid install and platform', function (array $body, string $invalidField) {
    $this->postJson('/api/v1/viewers', $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($invalidField);
})->with([
    'missing install_id' => [['platform' => 'ios'], 'install_id'],
    'install_id that is not a uuid' => [['install_id' => 'my-phone', 'platform' => 'ios'], 'install_id'],
    'missing platform' => [['install_id' => '0f8fad5b-d9cb-469f-a165-70867728950e'], 'platform'],
    'unknown platform' => [['install_id' => '0f8fad5b-d9cb-469f-a165-70867728950e', 'platform' => 'web'], 'platform'],
]);

it('gives different installs different Viewers', function () {
    $one = $this->postJson('/api/v1/viewers', ['install_id' => '0f8fad5b-d9cb-469f-a165-70867728950e', 'platform' => 'ios']);
    $two = $this->postJson('/api/v1/viewers', ['install_id' => '7c9e6679-7425-40de-944b-e07fc1f90ae7', 'platform' => 'ios']);

    expect($two->json('viewer.id'))->not->toBe($one->json('viewer.id'));
});
