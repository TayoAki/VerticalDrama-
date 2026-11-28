# Code review: v1 build (0779e26...29af5f1)

This review covers the 46 commits that built tickets 01–12. It was run with `.claude/skills/code-review`. There are two independent axes, each run in its own sub-agent. The findings below are lightly cleaned from their reports and are not re-ranked across the axes.

## Standards

Checked and clean:
- Every env var is in its `.env.example` with a comment.
- No `fetch` is called outside `src/api`.
- No tests use test IDs, Mockery, or `jest.mock` of our own modules.
- Money copy states one price.
- No avoided glossary terms appear.
- Episode access is ruled only in `EpisodeAccess`.
- Every integration has an interface, an HTTP adapter and a Fake.

### Documented-standard violations (hard)

1. **Tests verify through a database side channel** (CODING_STANDARDS: "don't verify through a side channel").
   - `tests/Feature/Api/V1/RevenueCatWebhookTest.php:169-176, 186, 205, 211, 225, 236, 255, 295, 306, 316, 337, 368` assert on `PlusEvent::sole()` and `PlusEvent::query()->count()`. Attribution and dedupe show up in the Partner revenue report (CMS seam), and Plus state shows up in `GET /me`.
   - `DeleteAccountTest.php:121` repeats what `expoPush()->sent()` already proves.
2. **Domain rules sit in Filament** ("not in … Filament resources").
   - `EpisodesRelationManager.php:183-213` (`saveEpisode`) saves the Episode and chooses `UploadCut` or `LinkCut` itself. Series and Vote have `Save*` domain classes; Episode has none.
   - `CloseVoteAction.php:44-48` holds the rule "the leading Option, or Option 1 on a tie", which belongs on `VoteResults`.
3. **Controllers do the work instead of calling one domain class.**
   - `SeriesController.php:19-23` builds the query inline.
   - `SignOutController.php:22-25` revokes the token inline.
   - `LandingPageController.php:25-41` calls `OpenLandingPage`, `AppLinks`, `Device` and `config()`.
4. **`declare(strict_types=1)` is missing** from `routes/web.php`, `routes/console.php`, `bootstrap/app.php`, `bootstrap/providers.php` and `config/services.php`.
5. **Responses are not API Resources.**
   - `DiscoverController.php:20-24` hand-builds its sections.
   - `LikeController.php:35` and the MyList and Reminder controllers return raw arrays.

### Baseline smells (judgement calls)

- **Plus duplication, and a second writer.**
  - `MergeViewers.php:81-93` re-implements `RefreshPlus::lastsLonger`.
  - It also writes the `plus_*` columns directly, although `MirrorPlus.php:23` says "RevenueCat is the only writer of these".
- **Access guard duplicated.**
  - The same `loadMissing(['series','cuts'])` plus "unavailable → throw" is repeated in `LikeEpisode.php:31`, `ReportEpisode.php:27` and `ShowVote.php:28`.
  - The signed-URL expiry is computed twice, in `StartPlayback.php:39` and `OpenLandingPage.php:42`.
- **SeriesCard loading duplicated.** `withCount('droppedEpisodes')->withExists(Series::cardStateOf($viewer))` appears in `Discover`, `MyList`, `ContinueWatching`, `Feed` and `SeriesController`.
- **Push pruning duplicated** between `NotifyViewers.php:44-54` and `CheckPushReceipts.php:33-41`.
- **Primitive Obsession.**
  - RevenueCat event types and environments are bare strings in `RecordPlusEvent` and `RevenueReport`.
  - `taken_down_at === null` is repeated in five places, and there is no `Episode::isTakenDown()`.
- **Middle Man / Shotgun Surgery.** `mobile/src/session/viewer-api.ts` only forwards each call with the token. Every new endpoint touches four files.
- **Dead code.**
  - `mobile/src/components/PlaceholderScreen.tsx` is no longer used.
  - `/` still serves Laravel's welcome page.
- **Small duplication.**
  - Create/Edit Series and Create/Edit Vote share the same try/catch.
  - `manage()` is duplicated in `DeleteAccountScreen` and `SubscriptionScreen`.
  - The two push jobs have the same shape.
- **Test style.** `discover.test.tsx:42,45`, `my-list.test.tsx:26` and `continue-watching.test.tsx:42` read `.props` instead of asserting on visible text.

## Spec

Checked and clean:
- No access leaks: no Locked URL or signed thumbnail reaches the client.
- Ballots are guarded by `ensureGranted()`.
- Episodes before their Drop are hidden everywhere.
- Status codes and Resource fields match the contract and `types.ts`.

### Missing or partial

1. **No Viewers lookup in the CMS.** Spec: "Resources: … Partners, Viewers (read-only lookup)".
2. **Terms and Privacy are placeholder text** (story 46). The owner must supply real, reviewed text.
3. **Account deletion doesn't revoke the Sign in with Apple token**, which Apple's account-deletion guidance asks for.
4. **Flow items not built:**
   - Flow 9: the resolving Episode doesn't say "You voted for this", and the vote results don't say "plus when the next episode drops".
   - Flow 16: the sign-in sheet doesn't appear "once, without blocking, after purchase".
   - Flow 21: there is no "AI-generated disclosure box" at publish time.
   - Flow 14: the landing card has no real app icon or rating.
5. **Story 33:** the Series card shows no Trope (`SeriesCardTile.tsx:37-45`), so the My List grid has none.

### Implemented but looks wrong

1. **The iPhone landing-page button goes to the App Store, not to a universal link.** Spec: "The CTA is a universal link to the same path, which falls back to the store URL". Safari never opens a same-domain link in the app, so the fix needs a second link host.
2. **The paywall backdrop is the blurred Series poster, not "the blurred frame"** (story 17). The stated reason is that a directory-scoped thumbnail token would unlock the playlist. A token scoped to the thumbnail file alone would not.
3. **Plus across an Apple merge bends ADR 0003.**
   - `MergeViewers` copies the longer expiry onto the surviving Viewer.
   - Later webhooks for the merged-in id find no Viewer (`RecordPlusEvent.php:104` skips trashed Viewers). So a refund or expiry under that id can't shorten the survivor's Plus.
4. **The paywall heading is fixed copy:** it always says "EP {n} · The cliffhanger", even on episode 15.
5. **The seed Votes are invented drafts.** Staff must replace them.
6. **`GET /feed?from_episode=` with an Episode of a Coming soon Series** lists that Series' Episodes as unavailable, with titles.

### Scope creep (all judged justified)

- `POST /auth/sign-out`.
- `/terms`, `/privacy`, `/support` and `SUPPORT_EMAIL`.
- The mobile routes `/episode/[id]` and `/more`.
- New columns: `viewers.plus_synced_at`, `plus_events.environment`, `viewers.merged_into_id`, `votes.voters_notified_at`, `series.adult_characters_confirmed_at`, `cuts.status_changed_at`, `hidden_series.hidden_at`.
- RevenueCat `SUBSCRIPTION_EXTENDED` and `TRANSFER` handling.
- "Put back up", "Dismiss", the Smart App Banner and CSV export.
- The spec's contract and schema should be updated to record all of these.

**Summary:** Standards has 5 hard violations and 9 smell groups. The worst hard violation is the side-channel webhook tests; the worst smell is the second writer of Plus. Spec has 5 missing items, 6 wrong-looking items and 0 unjustified additions. The worst is the iPhone landing button not opening the app on that Episode.

## Fix pass

One implementer fixes the items below. The owner must do the items marked **Owner**.

**Fixing:**
- Standards hard 1–5.
- These smells:
  - Plus single writer.
  - Access guard and expiry.
  - The SeriesCard scope.
  - Push pruning.
  - `isTakenDown()` and the RevenueCat enums.
  - Dead code (`/` and `PlaceholderScreen`).
  - Test style.
- Spec missing 1, 3, 4 (flows 9, 16 and 21) and 5.
- Spec wrong 1, 2, 3, 4 and 6.
- Spec contract and schema updates.

**Left as is (judgement):**
- The `viewer-api.ts` forwarding layer. It is the documented convention from ticket 01; revisit if the API grows.
- The Filament create/edit try/catch duplication, which is Filament's page pattern.
- The shared shape of the two push jobs.
- The `manage()` duplication.

**Owner:**
- Terms and Privacy text (spec missing 2).
- The real app icon and the store rating for the landing card (flow 14).
- The real Vote questions (spec wrong 5).
- The partner share basis, gross or net (ticket 11).

## Fix pass results

Checks after the pass: backend 457 Pest tests (1980 assertions) and Pint pass; mobile typecheck, lint and 178 Jest tests pass. Each fix's tests were written before its code. Refactors kept every existing test, and a test changed only where the behaviour changed on purpose: new fields in exact-shape tests, the EP 10 heading, and setup for the new Live and sign-in rules.

- **Standards hard 1 (side channels):** fixed. `RevenueCatWebhookTest` checks attribution, the sandbox filter, the event's day and dedupe on the Partner revenue page's "Revenue by Series" rows (`seriesRevenueOn()`, with `revenueTable()` moved to `tests/Pest.php`), and Plus through `GET /me`. Assertions on fields nothing shows (event id, payload, viewer id, product id) are gone. The 503'd transfer is now shown to be handled afresh by its retry (the fake gained `comeBackUp()`). `DeleteAccountTest:121` is gone. Its other database check (lines 96–109) stays: its comment explains that no API can show a deleted Viewer's rows, and the review didn't list it.
- **Standards hard 2 (rules in Filament):** fixed. The relation manager calls the new `App\Domain\Catalogue\SaveEpisode`, which saves the Episode and runs `UploadCut`/`LinkCut` in one transaction. The default winner is `VoteResults::leader()`.
- **Standards hard 3 (fat controllers):** fixed. `ShowSeries` and `SignOut` are new. `OpenLandingPage` returns a `LandingPage` with the device, link, button URL, App Store id and Pixel id, so the controller only renders it.
- **Standards hard 4 (strict types):** fixed in the five listed files. Untouched framework scaffold files (`AppServiceProvider`, `Controller`, the stock configs) were left alone.
- **Standards hard 5 (API Resources):** fixed with `DiscoverSectionResource`, `LikesResource`, `SavedResource` and `RemindedResource`. The JSON is unchanged, as the exact-JSON contract tests show.
- **Plus single writer (and spec wrong 3, ADR 0003):** fixed. `MirrorPlus` is the only writer of `plus_*`. `MergeViewers` calls `MirrorPlus::keepLonger()`, which uses `PlusEntitlement::lastsLongerThan()`, the rule `RefreshPlus` uses too. `RecordPlusEvent` resolves ids through `merged_into_id` to the end of the chain (`MergeChain`). Decision: a Viewer with several App User IDs is **refreshed from RevenueCat** (all ids, the longest Plus wins), not mirrored from one id's event. Otherwise an expiry under the merged id would wipe the survivor's own longer Plus, and a test covers that case. It answers 503 while RevenueCat is down, as TRANSFER already did. New tests cover a refund and an expiry under the old id, a chain of merges, and the 503.
- **Access guard and expiry:** fixed. `EpisodeAccess::ensureVisible()` loads its own relations and replaces the three guards. `SignedUrlExpiry::fromNow()` is the one place the expiry is computed.
- **SeriesCard scope:** fixed. All five card queries use `Series::query()->asCardsFor($viewer)`. It takes a non-null Viewer, because every caller has one.
- **Push pruning:** fixed. `PruneDevices::after()` serves both `NotifyViewers` and `CheckPushReceipts`.
- **`isTakenDown()` and the RevenueCat enums:** fixed. `Episode::isTakenDown()` is used in all five places. `EventType` and `Environment` enums are used in `RecordPlusEvent`, `RevenueReport`, the webhook parser and `PlusEvent` (an `environment` cast). Unknown event types are still logged as raw strings.
- **Dead code:** fixed. `PlaceholderScreen.tsx` is deleted. `/` is a Headcanon home page in the landing styles, with a store button for each URL that is set and the fan-fiction notice, and it starts no session. `welcome.blade.php` is removed.
- **Test style:** fixed. The three tests assert accessible names in order (`test/accessible-names.ts`) instead of reading `.props`.
- **Spec missing 1 (Viewers lookup):** fixed. It is a read-only `ViewerResource`: it matches a whole UUID (Postgres can't LIKE a uuid column), shows Plus/Ended/None with the date, Apple yes/no, and when the Viewer was created and deleted (merged ones too), and has no create, edit or delete. `Admin/ViewersTest` covers it.
- **Spec missing 3 (Apple revocation):** fixed. `POST /auth/apple` exchanges `authorization_code` at `/auth/token`, and `viewers.apple_refresh_token` keeps the token with the `encrypted` cast. `DELETE /me` sends it to `/auth/revoke`. Both go through `AppleId` (`HttpAppleId` signs a five-minute ES256 client secret, and `FakeAppleId` records revocations). Without the key, both steps are skipped. An Apple failure is logged and never blocks sign-in or deletion. The docs were checked on developer.apple.com. Decisions: the team id reuses `APPLE_TEAM_ID`, and only `APPLE_SIGN_IN_KEY_ID` and `APPLE_SIGN_IN_PRIVATE_KEY` are new, in `.env.example`, wizard stage 4 and `docs/deploy.md`. v1 has no Apple unlink (sign-out keeps the link), so only `DELETE /me` revokes. The app already sent the code.
- **Spec missing 4, flow 9:** fixed. The Vote resource has `next_episode_drops_at`, the next scheduled Drop in the Series that isn't taken down. The results card says "Next episode drops today / tomorrow / in N days / Jan 15". `FeedItem.voted_for_this` comes from one `withExists` (`Episode::votedForBy`), for a closed Vote whose winner is the Viewer's Ballot, and a query-count test checks it. The overlay shows a "You voted for this" pill.
- **Spec missing 4, flow 16:** fixed. After a purchase unlocks Plus, the sign-in sheet opens once over the Episode. It opens only where Sign in with Apple is available (iOS only, via the boundary) and only for a Viewer who isn't signed in. Storage key `sign_in_offered` records it. For You pauses under the sheet, as it does under the notification primer, and "Not now" plays on. Paywall tests where the offer isn't the point start with the key set, following the primer's convention.
- **Spec missing 4, flow 21:** fixed. The "Includes AI-generated content" box is stored as `series.ai_generated_disclosed_at` and required to go Live through `SaveSeries` (`AiGenerationNotDisclosed`). The Series page already carried the fan-fiction notice with all four points (fan work, unaffiliated, made with AI, 18+), so nothing was added there.
- **Spec missing 5 (story 33):** fixed. `SeriesCardTile` shows the Trope, and its accessible name includes it.
- **Spec wrong 1 (iPhone button):** fixed. With `APP_LINK_CTA_HOST` set, the iPhone CTA is `https://{host}/s/{slug}/e/{n}`, the host serves the same AASA, and `/s/...` there redirects to the device's store (a desktop goes to the landing page, and so does a missing store URL). Unset, the behaviour is as before. The Lead event still fires on `[data-cta]`. `app.config.ts` claims the host on iOS and in the Android intent filter (`EXPO_PUBLIC_LINK_CTA_HOST`), which is harmless because the host serves `assetlinks.json` too. The variables are in both `.env.example` files, `docs/deploy.md` and wizard stage 1.
- **Spec wrong 2 (blurred frame):** fixed. `thumbnailUrl()` now signs that one file in the reference code's query form, with no `token_path`. The adapter test pins it to a literal from the reference algorithm and checks it differs from the playlist's file and directory tokens. Decision: it is exposed as `EpisodeSummary.frame_url` (null unless Locked), because the paywall reads `GET /series/{slug}` rather than the feed. The paywall blurs it and falls back to the poster. The feed's Locked page and the web landing page still show the poster.
- **Spec wrong 4 (paywall heading):** fixed. "EP n · The cliffhanger" shows only at `free_episode_count + 1`, and "EP n · {title}" otherwise. The old EP 10 test now expects the title.
- **Spec wrong 6 (feed):** fixed. A `from_episode` whose Series isn't Live is ignored.
- **Spec contract and schema:** fixed. `spec.md` records every scope-creep addition and this pass's fields and variables, and `docs/deploy.md` and `vendor-research.md` record the file-scoped thumbnail token.
