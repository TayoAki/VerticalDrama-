<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Models\Viewer;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a Viewer's account, from Settings (App Store rule 5.1.1(v)).
 *
 * The Viewer is soft-deleted, and nothing left on it says who they were: the
 * install id and the Apple identity are replaced or cleared, which also lets
 * the install register again and the Apple ID sign in again as someone new.
 * Every token stops working, on every phone. Their own rows go, as
 * `ViewerTable` says (a soft delete cascades nothing). Ballots and Reports
 * stay, tied only to the anonymised Viewer: a Vote's results stay as they
 * were counted, and Staff still need the report.
 *
 * It doesn't cancel a store subscription, which only the person can do in
 * the App Store or Google Play; the app says so before they confirm.
 */
final class DeleteViewer
{
    public function __invoke(Viewer $viewer): void
    {
        DB::transaction(function () use ($viewer) {
            foreach (ViewerTable::all() as $table) {
                if ($table->forgottenOnDelete) {
                    DB::table($table->name)->where('viewer_id', $viewer->id)->delete();
                }
            }

            $viewer->tokens()->delete();
            $viewer->forceFill([
                'install_id' => "deleted:{$viewer->id}",
                'apple_sub' => null,
                'email' => null,
            ])->save();
            $viewer->delete();
        });
    }
}
