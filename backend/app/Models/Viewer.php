<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Catalogue\CutKind;
use Carbon\CarbonImmutable;
use Database\Factories\ViewerFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

/**
 * A person using the app. A Viewer exists from first launch as an anonymous
 * device identity (ADR 0005) and authenticates with Sanctum tokens.
 *
 * @property string $id
 * @property string $install_id
 * @property string|null $apple_sub
 * @property string|null $apple_refresh_token Apple's refresh token, encrypted at rest
 * @property string|null $merged_into_id
 * @property string|null $email
 * @property CutKind $preferred_cut
 * @property CarbonImmutable|null $plus_expires_at
 * @property string|null $plus_product_id
 * @property bool $plus_will_renew
 * @property CarbonImmutable|null $plus_synced_at
 */
#[Fillable(['install_id', 'preferred_cut'])]
class Viewer extends Model implements AuthenticatableContract
{
    /** @use HasFactory<ViewerFactory> */
    use Authenticatable, HasApiTokens, HasFactory, HasUuids, SoftDeletes;

    /** Column defaults, so a Viewer that was just created reports them too. */
    protected $attributes = [
        'preferred_cut' => 'anime',
        'plus_will_renew' => false,
    ];

    protected $hidden = ['apple_refresh_token'];

    protected function casts(): array
    {
        return [
            'preferred_cut' => CutKind::class,
            'plus_expires_at' => 'immutable_datetime',
            'plus_will_renew' => 'boolean',
            'plus_synced_at' => 'immutable_datetime',
            'apple_refresh_token' => 'encrypted',
        ];
    }

    /**
     * Plus is active while the expiry mirrored from RevenueCat is in the future.
     */
    public function hasPlus(): bool
    {
        return $this->plus_expires_at?->isFuture() ?? false;
    }

    public function isSignedIn(): bool
    {
        return $this->apple_sub !== null;
    }
}
