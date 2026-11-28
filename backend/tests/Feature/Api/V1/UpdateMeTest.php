<?php

declare(strict_types=1);

it('changes the Viewer\'s preferred Cut', function () {
    actingAsViewer();

    $this->patchJson('/api/v1/me', ['preferred_cut' => 'real'])
        ->assertOk()
        ->assertJsonPath('viewer.preferred_cut', 'real');

    $this->getJson('/api/v1/me')->assertJsonPath('viewer.preferred_cut', 'real');
});

it('only accepts the Anime or Real Cut', function (mixed $cut) {
    actingAsViewer();

    $this->patchJson('/api/v1/me', ['preferred_cut' => $cut])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('preferred_cut');

    $this->getJson('/api/v1/me')->assertJsonPath('viewer.preferred_cut', 'anime');
})->with([
    'another kind' => 'live_action',
    'wrong case' => 'Real',
    'empty' => '',
    'missing' => null,
]);

it('changes only the settings it names', function () {
    actingAsViewer()->update(['preferred_cut' => 'real']);

    $this->patchJson('/api/v1/me', [])
        ->assertOk()
        ->assertJsonPath('viewer.preferred_cut', 'real');
});

it('requires a Viewer token to change the preferred Cut', function () {
    $this->patchJson('/api/v1/me', ['preferred_cut' => 'real'])->assertUnauthorized();
});
