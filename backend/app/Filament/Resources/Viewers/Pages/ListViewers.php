<?php

declare(strict_types=1);

namespace App\Filament\Resources\Viewers\Pages;

use App\Filament\Resources\Viewers\ViewerResource;
use Filament\Resources\Pages\ListRecords;

final class ListViewers extends ListRecords
{
    protected static string $resource = ViewerResource::class;
}
