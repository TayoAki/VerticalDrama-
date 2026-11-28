# 04: Anime | Real toggle and the episodes sheet

**What to build:** A segmented Anime | Real toggle at the top of the player switches to the other Cut at the same position, and the choice persists on the Viewer. The "eps" button on the action rail opens a half-height sheet with every Episode (free, locked, current highlighted). Tapping a Free episode jumps to it; tapping a Locked one routes to the paywall route (placeholder until 05).

**Blocked by:** 03

**Status:** done

- [x] Playback respects `preferred_cut` and falls back to the other Cut when one isn't ready (`available_cuts` in response); `PATCH /me {preferred_cut}` persists
- [x] Mobile toggle hidden when only one Cut exists; switching keeps position
- [x] Episodes sheet using `GET /series/{slug}` data; jump-to-episode in the feed (`GET /feed?from_episode=`)
- [x] Screen tests for switching Cut (position kept, preference saved) and jumping from the sheet

## Comments

### Done, and how it was checked

- Backend: 131 Pest tests (453 assertions), 4 of them new, in `PlaybackTest`: an explicit `cut` whose Cut is processing or failed falls back to the other (2 dataset rows), an explicit `cut` the Episode has no Cut of falls back to the only one, and a Cut saved with `PATCH /me` plays on every later Episode. The behaviour was already there from 03, so these pin it down; searching all Cuts instead of only the ready ones fails them. `PATCH /me` already existed from ticket 01 (`UpdateMeRequest`, `SetPreferredCut`, `UpdateMeTest`), so no backend code changed.
- Mobile: 49 Jest tests, 11 of them new: the toggle 4 (`test/cut-toggle.test.tsx`), the sheet 5 (`test/episodes-sheet.test.tsx`) and the Series page 2. One Series page test now also expects the `jump` param. These mutations each fail a test: loading the new Cut at the resume point instead of the player's position, not refreshing the prefetch after a switch, dropping `jump` from the feed's key, `router.navigate` instead of `router.dismissTo`, and a current row that jumps instead of closing the sheet. Typecheck and lint are clean, and `npx expo export --platform ios` bundles. There is no simulator, so the native `formSheet`, its detents and the HLS source swap still need device QA.

### Decisions and deviations

- **Toggle** (`src/watching/CutToggle.tsx`): a pill centred at the top of the player (under the safe area). The playing Cut's segment is filled, as in SoundCloud's pill and Instagram's Reels | Friends. It is a `tablist` labelled "Cut" with one `tab` per Cut, whose `aria-selected` is the Cut playing, so tests use `getByRole('tab', { name: 'Real' })` and `toBeSelected()`. It renders only when `available_cuts` has two entries.
- **Switching** is `switchCut(cut)` on `useEpisodePlayback`'s ready state. It calls `startPlayback(id, { cut })` and, once that answers, `player.load({ url, startAtSeconds: player.getPosition() })` (the position when the new URL arrives, not when the Viewer tapped), then `PATCH /me`. The old Cut keeps playing until the new URL is in. If that fetch fails, nothing changes and nothing is saved. After a switch, the prefetched next Episode is fetched again in the new Cut. Until `PATCH /me` has succeeded, later fetches send `cut` by name so a quick swipe can't race the save. After that they send nothing again, so a preference changed elsewhere (10's Settings) applies.
- **The episodes sheet is a route,** `app/episodes.tsx` → `src/watching/EpisodesSheet.tsx`, opened with `/episodes?slug=&current={episode id}`. `Root.tsx` registers it as a `formSheet` with detents `[0.5, 1]`, a grabber and the surface colour. A route rather than an RN `Modal`, so the paywall modal can sit on top of it, and so For You loses focus: **the video pauses while the sheet is open**, saves progress and plays on when it closes. The sheet fetches `GET /series/{slug}` itself, with the usual `Loading` and `LoadFailed`/Try again, and scrolls the current row into view on layout.
- **`EpisodeRow` now serves both lists.** It takes `seriesId` and optional `current`. A Free (granted) row jumps the feed, and a Locked row pushes `/paywall?series_id=&episode_number=` on the Series page too, which 02 left for 04 or 05. The current row is highlighted, has `aria-selected`, its name ends in "Playing" when it's playable (a Locked current row keeps "Locked"), and tapping it just closes the sheet (`router.back()`). Unavailable rows stay disabled.
- **Same-param jump: I used a nonce.** `feedAt(episodeId)` in `src/watching/feedAt.ts` returns `{ pathname: '/', params: { from_episode, jump } }`, where `jump` is a counter. `ForYouScreen` keys its feed by `from_episode` and `jump`, so every jump reloads the feed at that Episode, even when `from_episode` hasn't changed. It's one code path for the sheet and the Series page, and it also covers Episodes before the feed's Resume point, which scrolling the pager couldn't reach.
- **Bug fixed from 02/03: jumping used to stack a second For You.** `router.navigate({ pathname: '/' })` from the Series page, or from the sheet, pushed a new `(tabs)` on the root stack instead of going back to the existing one. That left two pagers (and two `useEpisodePlayback`s) on the one player, with the Series page under them. Jumps now use `router.dismissTo(feedAt(id))` (expo-router's `POP_TO`), which pops back to the existing tabs and sets the params. Tests check this with `getAllByLabelText('For You feed', { includeHiddenElements: true })` having length 1.
- **Rail:** `RailButton` takes an optional `onPress` and is disabled without one. Only "N eps" has one so far; 07 wires the others.
- **Fake API:** `startPlayback` now plays the Cut asked for, else the Viewer's `preferred_cut`, when it's in `available_cuts`, else the first one, like the backend does. `aPlayback`'s Real URL is `https://bunny.test/episode-{id}-real/playlist.m3u8`; the Anime one is unchanged. Give an Episode both Cuts with `playback: { 101: { available_cuts: ['anime', 'real'] } }`.
- `PATCH /me`'s Form Request was left as it is (`preferred_cut` required). When 10 adds fields, change it to `sometimes|required` per field.

### For later tickets

- **05:** the paywall can now open from the feed, from the sheet (on top of it) and from the Series page. After a purchase, send the Viewer to the Episode with `router.dismissTo(feedAt(episodeId))`. That pops the paywall and anything under it, and reloads the feed with the new access. The paywall params carry `episode_number`, not the id, so look the id up or add it to the params. Closing the paywall over the sheet goes back to the sheet.
- **08:** to open an Episode from a deep link, navigate with `feedAt(id)` (and `dismissTo` if other screens may be open). Then a link to the Episode already in `from_episode` still opens it.
- **10:** Settings' default Cut should `PATCH /me` too. The feed picks it up on the next Episode unless the Viewer toggled in the last moments (see Switching above). `useSession().viewer.preferred_cut` is **not** updated by the toggle. Give the session a way to set the Viewer (05 may add one for Plus) if Settings reads it from there.
- **07:** `RailButton` takes `onPress` now; pass one to like, save and share.
- **Testing:** to switch Cuts in a test, press `getByRole('tab', { name: 'Real' })`. The sheet's rows are buttons named `EP n · Title · Play | Locked | Playing`, and the sheet's heading is the Series title.
