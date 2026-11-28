<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Catalogue\SeriesStatus;
use App\Domain\Catalogue\Trope;
use Carbon\CarbonImmutable;
use Closure;
use Database\Factories\SeriesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * One fan-fiction show: a World, a Trope and an ordered run of Episodes.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $world
 * @property Trope $trope
 * @property string $synopsis
 * @property string|null $poster_path
 * @property SeriesStatus $status
 * @property CarbonImmutable|null $drops_at
 * @property int $free_episode_count
 * @property int|null $partner_id
 * @property int $sort_order
 * @property CarbonImmutable|null $adult_characters_confirmed_at
 * @property CarbonImmutable|null $ai_generated_disclosed_at
 * @property-read Partner|null $partner
 */
#[Fillable(['slug', 'title', 'world', 'trope', 'synopsis', 'poster_path', 'status', 'drops_at', 'free_episode_count', 'partner_id', 'sort_order'])]
class Series extends Model
{
    /** @use HasFactory<SeriesFactory> */
    use HasFactory;

    /**
     * Posters live on the `public` disk for now. Production should move them
     * to Bunny Storage or S3.
     */
    public const string POSTER_DISK = 'public';

    protected $attributes = [
        'status' => 'coming_soon',
        'free_episode_count' => 7,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'trope' => Trope::class,
            'status' => SeriesStatus::class,
            'drops_at' => 'immutable_datetime',
            'free_episode_count' => 'integer',
            'sort_order' => 'integer',
            'adult_characters_confirmed_at' => 'immutable_datetime',
            'ai_generated_disclosed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<Episode, $this>
     */
    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('number')->chaperone();
    }

    /**
     * The Episodes Viewers can see. An Episode before its Drop is invisible to
     * them, so every list and count shown to a Viewer uses this, never
     * `episodes`. Asked about directly, such an Episode is unavailable.
     *
     * @return HasMany<Episode, $this>
     */
    public function droppedEpisodes(): HasMany
    {
        return $this->episodes()->dropped();
    }

    /**
     * Viewers' Reminders to be notified when this Series goes Live.
     *
     * @return HasMany<Reminder, $this>
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    /**
     * For `withExists()` or `loadExists()`: sets `reminded`, whether the Viewer
     * has a Reminder on the Series, which every SeriesCard shows.
     *
     * @return array<string, Closure(Builder<Reminder>): mixed>
     */
    public static function remindedBy(Viewer $viewer): array
    {
        return ['reminders as reminded' => fn (Builder $query) => $query->whereBelongsTo($viewer)];
    }

    /**
     * Loads what a SeriesCard shows, as the Viewer sees it: the count of
     * dropped Episodes (`dropped_episodes_count`; Episodes before their Drop
     * don't count), and whether the Series is `saved` to the Viewer's My List
     * and `reminded`. Every query that returns cards uses it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function asCardsFor(Builder $query, Viewer $viewer): void
    {
        $query->withCount('droppedEpisodes')->withExists([...self::savedBy($viewer), ...self::remindedBy($viewer)]);
    }

    /**
     * @return BelongsTo<Partner, $this>
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Every Viewer's save of this Series to My List.
     *
     * @return HasMany<SavedSeries, $this>
     */
    public function saves(): HasMany
    {
        return $this->hasMany(SavedSeries::class);
    }

    /**
     * For `withExists()` or `loadExists()`: sets `saved`, whether the Series is
     * in the Viewer's My List, which every SeriesCard shows.
     *
     * @return array<string, Closure(Builder<SavedSeries>): mixed>
     */
    public static function savedBy(Viewer $viewer): array
    {
        return ['saves as saved' => fn (Builder $query) => $query->whereBelongsTo($viewer)];
    }

    public function isLive(): bool
    {
        return $this->status === SeriesStatus::Live;
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path === null ? null : Storage::disk(self::POSTER_DISK)->url($this->poster_path);
    }
}
