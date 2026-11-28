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
