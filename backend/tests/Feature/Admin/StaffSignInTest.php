<?php

declare(strict_types=1);

use Database\Seeders\StaffSeeder;
use Filament\Auth\Pages\Login;
use Livewire\Livewire;

it('sends guests to the admin sign-in page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lets the Staff member seeded from the environment sign in to the admin', function () {
    config([
        'headcanon.admin.email' => 'staff@headcanon.test',
        'headcanon.admin.password' => 'correct horse battery staple',
    ]);
    $this->seed(StaffSeeder::class);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'staff@headcanon.test',
            'password' => 'correct horse battery staple',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    $this->get('/admin')->assertOk();
});

it('refuses the wrong password', function () {
    config([
        'headcanon.admin.email' => 'staff@headcanon.test',
        'headcanon.admin.password' => 'correct horse battery staple',
    ]);
    $this->seed(StaffSeeder::class);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'staff@headcanon.test',
            'password' => 'wrong',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->get('/admin')->assertRedirect('/admin/login');
});
