<?php

declare(strict_types=1);

use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\Partners\Pages\EditPartner;
use App\Filament\Resources\Series\Pages\CreateSeries;
use App\Filament\Resources\Series\Pages\EditSeries;
use App\Models\Partner;
use App\Models\Series;
use App\Models\User;
use Livewire\Livewire;

/*
 * Staff keep the Partners (outside fan-fiction pages that make a Series'
 * Episodes under a revenue split) and say which Partner makes each Series.
 */

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

/** The Partner a Viewer sees on a Series page. */
function partnerNameViewersSee(string $slug): ?string
{
    actingAsViewer();

    return test()->getJson("/api/v1/series/{$slug}")->assertOk()->json('series.partner_name');
}

it('lets Staff add a Partner with its handle and revenue share', function () {
    Livewire::test(CreatePartner::class)
        ->fillForm([
            'name' => 'Hogwarts After Dark',
            'handle' => '@hogwartsafterdark',
            'revenue_share_percent' => '12.5',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->get('/admin/partners')->assertOk()
        ->assertSeeInOrder(['Hogwarts After Dark', '@hogwartsafterdark', '12.5%']);
});

it('takes any revenue share from 0% to 100%, to the hundredth of a percent', function (string $share, string $listed) {
    Livewire::test(CreatePartner::class)
        ->fillForm(['name' => 'Hogwarts After Dark', 'revenue_share_percent' => $share])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->get('/admin/partners')->assertOk()->assertSeeInOrder(['Hogwarts After Dark', $listed]);
})->with([
    'nothing' => ['0', '0%'],
    'everything' => ['100', '100%'],
    'a hundredth of a percent' => ['33.33', '33.33%'],
]);

it('refuses a revenue share outside 0% to 100% or finer than a hundredth of a percent', function (mixed $share) {
    Livewire::test(CreatePartner::class)
        ->fillForm(['name' => 'Hogwarts After Dark', 'revenue_share_percent' => $share])
        ->call('create')
        ->assertHasFormErrors(['revenue_share_percent']);

    $this->get('/admin/partners')->assertOk()->assertDontSee('Hogwarts After Dark');
})->with([
    'below 0%' => ['-1'],
    'above 100%' => ['100.01'],
    'a thousandth of a percent' => ['12.345'],
    'not a number' => ['half'],
    'missing' => [null],
]);

it('lets Staff change a Partner’s revenue share', function () {
    $partner = Partner::factory()->create(['name' => 'Hogwarts After Dark', 'revenue_share_percent' => 50]);

    Livewire::test(EditPartner::class, ['record' => $partner->getRouteKey()])
        ->assertSchemaStateSet(['revenue_share_percent' => '50.00'])
        ->fillForm(['revenue_share_percent' => '40'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/admin/partners')->assertOk()->assertSee('40%')->assertDontSee('50%');
});

it('lets Staff say which Partner makes a Series', function () {
    Partner::factory()->create(['name' => 'Winchester Tapes']);
    $partner = Partner::factory()->create(['name' => 'Hogwarts After Dark']);

    Livewire::test(CreateSeries::class)
        ->fillForm([
            'title' => 'Miss Malfoid',
            'slug' => 'miss-malfoid',
            'world' => 'Harry Potter',
            'trope' => 'enemies_to_lovers',
            'synopsis' => 'She keeps falling into Harry Potter.',
            'status' => 'coming_soon',
            'partner_id' => $partner->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(partnerNameViewersSee('miss-malfoid'))->toBe('Hogwarts After Dark');
});

it('lets Staff change or remove a Series’ Partner', function () {
    $before = Partner::factory()->create(['name' => 'Hogwarts After Dark']);
    $after = Partner::factory()->create(['name' => 'Winchester Tapes']);
    $series = Series::factory()->for($before)->create(['slug' => 'miss-malfoid']);

    Livewire::test(EditSeries::class, ['record' => $series->getRouteKey()])
        ->assertSchemaStateSet(['partner_id' => $before->id])
        ->fillForm(['partner_id' => $after->id])
        ->call('save')
        ->assertHasNoFormErrors();
    expect(partnerNameViewersSee('miss-malfoid'))->toBe('Winchester Tapes');

    Livewire::test(EditSeries::class, ['record' => $series->getRouteKey()])
        ->fillForm(['partner_id' => null])
        ->call('save')
        ->assertHasNoFormErrors();
    expect(partnerNameViewersSee('miss-malfoid'))->toBeNull();
});

it('lists each Partner with how many Series it makes', function () {
    $partner = Partner::factory()->create(['name' => 'Hogwarts After Dark']);
    Series::factory()->for($partner)->count(2)->create();

    $this->get('/admin/partners')->assertOk()->assertSeeInOrder(['Hogwarts After Dark', '2 Series']);
    $this->get("/admin/partners/{$partner->id}/edit")->assertOk();
    $this->get('/admin/partners/create')->assertOk();
});
