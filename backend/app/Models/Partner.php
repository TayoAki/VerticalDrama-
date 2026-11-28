<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PartnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An outside fan-fiction page that makes the Episodes of a Series under a
 * revenue split. Ticket 11 adds the Partners resource and the revenue report.
 *
 * @property int $id
 * @property string $name
 * @property string|null $handle
 * @property string $revenue_share_percent
 */
#[Fillable(['name', 'handle', 'revenue_share_percent'])]
class Partner extends Model
{
    /** @use HasFactory<PartnerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'revenue_share_percent' => 'decimal:2',
        ];
    }
}
