<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Models\Viewer;

/**
 * Where merges after Sign in with Apple have left a person's Viewers. A
 * merged Viewer is soft-deleted with `merged_into_id` pointing at the Viewer
 * it merged into, which may itself have merged since, so both questions
 * follow the chain to its end.
 */
final class MergeChain
{
    /**
     * The Viewer this one is now: itself, or the Viewer it merged into, however
     * many merges on. Null when the chain ends at a deleted account.
     */
    public static function survivorOf(Viewer $viewer): ?Viewer
    {
        $seen = [];
        while ($viewer->merged_into_id !== null && ! isset($seen[$viewer->id])) {
            $seen[$viewer->id] = true;
            $next = Viewer::withTrashed()->find($viewer->merged_into_id);
            if ($next === null) {
                return null;
            }
            $viewer = $next;
        }

        return $viewer->trashed() ? null : $viewer;
    }

    /**
     * The ids of every Viewer merged into this one, however many merges back.
     * RevenueCat may still know a purchase by any of them, until a restore
     * moves it to this Viewer's id.
     *
     * @return list<string>
     */
    public static function idsMergedInto(Viewer $viewer): array
    {
        $ids = [];
        $next = [$viewer->id];
        while ($next !== []) {
            $next = array_values(array_diff(
                Viewer::onlyTrashed()->whereIn('merged_into_id', $next)->pluck('id')->all(),
                $ids,
                [$viewer->id],
            ));
            $ids = [...$ids, ...$next];
        }

        return $ids;
    }
}
