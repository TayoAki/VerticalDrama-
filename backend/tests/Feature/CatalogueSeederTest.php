<?php

declare(strict_types=1);

use Database\Seeders\CatalogueSeeder;

/*
 * The playbook's launch slate, as a Viewer without Plus sees it in the app.
 */

beforeEach(function () {
    $this->seed(CatalogueSeeder::class);
    actingAsViewer();
});

it('files the playbook’s six Worlds under their Tropes, Miss Malfoid Live and the rest Coming soon', function () {
    $sections = $this->getJson('/api/v1/discover')->assertOk()->json('sections');

    expect(array_map(fn (array $section) => [
        $section['label'],
        array_map(fn (array $card) => [$card['world'], $card['status']], $section['series']),
    ], $sections))->toBe([
        ['Enemies to lovers', [['Harry Potter', 'live']]],
        ['Found family', [['Supernatural', 'coming_soon']]],
        ['Love triangle', [['The Vampire Diaries', 'coming_soon']]],
        ['Rivals to partners', [['Sherlock Holmes', 'coming_soon']]],
        ['Haunted AU', [['Insidious', 'coming_soon']]],
        ['Crossover what-if', [['Marvel', 'coming_soon']]],
    ]);

    $comingSoon = collect($sections)->flatMap(fn (array $section) => $section['series'])->where('status', 'coming_soon');
    expect($comingSoon->every(fn (array $card) => $card['drops_at'] !== null && $card['episode_count'] === 0))->toBeTrue();
});

it('seeds Miss Malfoid’s 20-Episode season with episodes 1–7 free and 8–20 locked', function () {
    $response = $this->getJson('/api/v1/series/miss-malfoid')->assertOk();

    $response->assertJsonPath('series.title', 'Miss Malfoid')
        ->assertJsonPath('series.world', 'Harry Potter')
        ->assertJsonPath('series.trope', 'enemies_to_lovers')
        ->assertJsonPath('series.free_episode_count', 7)
        ->assertJsonPath('series.episode_count', 20);

    $episodes = $response->json('episodes');
    expect(array_column($episodes, 'number'))->toBe(range(1, 20))
        ->and(array_column($episodes, 'access', 'number'))->toBe(array_fill(1, 7, 'granted') + array_fill(8, 13, 'locked'))
        ->and($episodes[0]['title'])->toBe('Accident #1')
        ->and($episodes[19]['title'])->toBe('Not an Accident');
});

it('can run again without duplicating anything', function () {
    $this->seed(CatalogueSeeder::class);

    $sections = $this->getJson('/api/v1/discover')->json('sections');
    expect(collect($sections)->sum(fn (array $section) => count($section['series'])))->toBe(6)
        ->and($this->getJson('/api/v1/series/miss-malfoid')->json('series.episode_count'))->toBe(20);
});
