<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Resources\Partners\PartnerResource;
use Filament\Resources\Pages\EditRecord;

/**
 * There is no Delete here on purpose: the revenue report credits each Series to
 * its current Partner, so deleting one would drop its Series from the
 * Partner's past totals.
 */
final class EditPartner extends EditRecord
{
    protected static string $resource = PartnerResource::class;
}
