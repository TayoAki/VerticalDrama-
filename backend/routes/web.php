<?php

declare(strict_types=1);

use App\Http\Controllers\Web\LandingPageController;
use App\Http\Controllers\Web\WellKnownController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', function () {
    return view('welcome');
});

// Headcanon links and the files that let the app open them, and the public
// pages. Ad clicks land here, so they start no session and set no cookies.
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])->group(function () {
    Route::get('.well-known/apple-app-site-association', [WellKnownController::class, 'appleAppSiteAssociation']);
    Route::get('.well-known/assetlinks.json', [WellKnownController::class, 'assetLinks']);
    Route::get('s/{series:slug}/e/{number}', [LandingPageController::class, 'show'])->whereNumber('number');

    // The legal pages the paywall and Settings link to, and the support page.
    Route::view('terms', 'legal.terms');
    Route::view('privacy', 'legal.privacy');
    Route::view('support', 'legal.support');
});
