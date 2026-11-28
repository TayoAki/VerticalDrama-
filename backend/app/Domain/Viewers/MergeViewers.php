<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Domain\Plus\RefreshPlus;
use App\Integrations\RevenueCat\RevenueCatUnavailable;
use App\Models\Viewer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Merges the anonymous Viewer on a phone into the Viewer its Apple identity
 * is already linked to, after Sign in with Apple. The linked Viewer survives
 * and takes over every row the anonymous one had (`ViewerTable::all()`):
 * where both have a row for the same thing (an Episode's progress, a Vote's
 * Ballot, a saved Series), one row stays, as `ViewerTable` says. Then the
 * anonymous Viewer is soft-deleted, with its install id freed and its tokens
 * revoked.
 *
 * Plus: each Viewer's mirror is RevenueCat's word about its own App User ID
 * (ADR 0003), and RevenueCat keeps a purchase under the id that made it until
 * a restore moves it. Now that both ids are one person, the survivor keeps
 * whichever Plus lasts longer, then asks RevenueCat about both (`RefreshPlus`
 * reads every merged id). If RevenueCat can't answer, the longer mirror stands
 * until the next refresh or webhook.
 */
final readonly class MergeViewers
{
    public function __construct(private RefreshPlus $refreshPlus) {}

    public function __invoke(Viewer $merged, Viewer $into): Viewer
    {
        DB::transaction(function () use ($merged, $into) {
            foreach (ViewerTable::all() as $table) {
                self::moveRows($table, $merged, $into);
            }
            self::keepLongerPlus($merged, $into);

            $merged->tokens()->delete();
            $merged->forceFill([
                // Frees the install id, so this install can register again if it ever has to.
                'install_id' => "merged:{$merged->id}",
                'merged_into_id' => $into->id,
            ])->save();
            $merged->delete();
        });

        try {
            ($this->refreshPlus)($into);
        } catch (RevenueCatUnavailable) {
            // The longer mirror stands; the app's next refresh or RevenueCat's next webhook settles it.
        }

        return $into;
    }

    private static function moveRows(ViewerTable $table, Viewer $from, Viewer $into): void
    {
        $rows = fn (Viewer $viewer) => DB::table($table->name)->where('viewer_id', $viewer->id);

        if ($table->uniqueBy !== null) {
            $column = $table->uniqueBy;
            // What both Viewers have a row for, and which of those the merged Viewer's row wins.
            $both = $rows($into)->whereIn($column, $rows($from)->select($column))->pluck($column);
            $mergedWins = collect();
            if ($table->laterWins !== null) {
                $theirs = $rows($from)->whereIn($column, $both)->pluck($table->laterWins, $column);
                $ours = $rows($into)->whereIn($column, $both)->pluck($table->laterWins, $column);
                $mergedWins = $both->filter(fn ($key) => CarbonImmutable::parse($theirs[$key])->isAfter(CarbonImmutable::parse($ours[$key])));
            }

            $rows($into)->whereIn($column, $mergedWins)->delete();
            $rows($from)->whereIn($column, $both->diff($mergedWins))->delete();
        }

        $rows($from)->update(['viewer_id' => $into->id]);
    }

    private static function keepLongerPlus(Viewer $merged, Viewer $into): void
    {
        if ($merged->plus_expires_at === null
            || ($into->plus_expires_at !== null && ! $merged->plus_expires_at->isAfter($into->plus_expires_at))) {
            return;
        }

        $into->forceFill([
            'plus_expires_at' => $merged->plus_expires_at,
            'plus_product_id' => $merged->plus_product_id,
            'plus_will_renew' => $merged->plus_will_renew,
            'plus_synced_at' => $merged->plus_synced_at,
        ])->save();
    }
}
