<?php

declare(strict_types=1);

use App\Models\Viewer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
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
