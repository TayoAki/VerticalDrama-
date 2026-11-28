<?php

declare(strict_types=1);

use App\Filament\Resources\Series\Pages\EditSeries;
use App\Integrations\Apple\AppleId;
use App\Integrations\Apple\FakeAppleId;
use App\Integrations\Bunny\BunnyStream;
use App\Integrations\Bunny\FakeBunnyStream;
use App\Integrations\Expo\ExpoPush;
use App\Integrations\Expo\FakeExpoPush;
use App\Integrations\Expo\PushMessage;
use App\Integrations\RevenueCat\FakeRevenueCat;
use App\Integrations\RevenueCat\RevenueCat;
use App\Models\Series;
use App\Models\User;
use App\Models\Viewer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Authenticate the next API requests as a Viewer (a fresh one unless given).
 */
function actingAsViewer(?Viewer $viewer = null): Viewer
{
    $viewer ??= Viewer::factory()->create();

    Sanctum::actingAs($viewer, guard: 'sanctum');

    return $viewer;
}

/**
 * Sends the next API requests with this bearer token (or none), as the app
 * would. The guard otherwise remembers the Viewer the previous request
 * authenticated for the rest of the test, whatever token comes next.
 */
function withViewerToken(?string $token): TestCase
{
    app('auth')->forgetGuards();

    return $token === null ? test()->withoutToken() : test()->withToken($token);
}

/**
 * The fake Bunny Stream library every test runs against (bound in TestCase).
 */
function bunny(): FakeBunnyStream
{
    return app(BunnyStream::class);
}

/**
 * The fake RevenueCat project every test runs against (bound in TestCase).
 */
function revenueCat(): FakeRevenueCat
{
    return app(RevenueCat::class);
}

/**
 * The fake Sign in with Apple every test runs against (bound in TestCase).
 */
function appleId(): FakeAppleId
{
    return app(AppleId::class);
}

/**
 * The fake Expo push service every test runs against (bound in TestCase).
 */
function expoPush(): FakeExpoPush
{
    return app(ExpoPush::class);
}

/**
 * The token of every push sent so far, one entry per push, sorted.
 *
 * @return list<string>
 */
function pushedTokens(): array
{
    return collect(expoPush()->sent())->map(fn (PushMessage $message) => $message->to)->sort()->values()->all();
}

/**
 * Staff switch a Coming soon Series to Live in the CMS, which pushes to
 * everyone with a Reminder on it.
 */
function goLiveInTheCms(Series $series): void
{
    test()->actingAs(User::factory()->create());

    Livewire::test(EditSeries::class, ['record' => $series->getRouteKey()])
        ->fillForm(['status' => 'live', 'adult_characters_confirmed' => true, 'ai_generated_disclosed' => true])
        ->call('save')
        ->assertHasNoFormErrors();
}

/**
 * A table on a CMS page (by its `aria-label`), row by row, as Staff read it.
 *
 * @return list<list<string>>
 */
function revenueTable(Testable $page, string $name): array
{
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="utf-8"?>'.$page->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $rows = (new DOMXPath($document))->query("//table[@aria-label='{$name}']//tr");

    return collect($rows)
        ->map(fn (DOMElement $row) => collect($row->childNodes)
            ->filter(fn (DOMNode $cell) => $cell instanceof DOMElement)
            ->map(fn (DOMElement $cell) => trim((string) preg_replace('/\s+/u', ' ', $cell->textContent)))
            ->values()
            ->all())
        ->all();
}
