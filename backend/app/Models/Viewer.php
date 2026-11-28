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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

/**
 * A person using the app. A Viewer exists from first launch as an anonymous
 * device identity (ADR 0005) and authenticates with Sanctum tokens.
 *
 * @property string $id
 * @property string $install_id
 * @property string|null $apple_sub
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

    protected function casts(): array
    {
        return [
            'preferred_cut' => CutKind::class,
            'plus_expires_at' => 'immutable_datetime',
            'plus_will_renew' => 'boolean',
            'plus_synced_at' => 'immutable_datetime',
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

    /**
     * The anonymous Viewers merged into this one after Sign in with Apple
     * (they are soft-deleted). RevenueCat may still know a purchase by one of
     * their ids, until a restore moves it to this Viewer's.
     *
     * @return HasMany<self, $this>
     */
    public function mergedViewers(): HasMany
    {
        return $this->hasMany(self::class, 'merged_into_id')->onlyTrashed();
    }
}
