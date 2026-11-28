# Spec: Headcanon v1

Status: ready-for-agent

Sources: `docs/flows.md` (23 flows with Mobbin references), the *Fan-Fiction Shows Playbook*, `GLOSSARY.md` and `docs/adr/`.

## Problem Statement

Fans want new stories with the characters they love, and short-drama apps already prove people will pay to keep watching one- to two-minute cliffhanger episodes (DramaWave makes about $10M a month). But the category runs on billionaire-revenge plots and coin-based paywalls. Fan-fiction creators pull 100M+ views on TikTok and Instagram, yet they have no app to monetise those viewers: a viewer who wants episode 8 has nowhere to go.

## Solution

Headcanon is a vertical short-drama app for fan fiction. It opens straight into episode 1 of a Live Series. Viewers swipe through Episodes and switch between the Anime and Real Cut. Episodes 1–7 are free. Swiping into episode 8, on the season's biggest Cliffhanger, opens one simple paywall: Plus at $8.99/week, no coins, cancel anytime. Fans vote on what happens next at the end of every Episode they can watch. Discover lists every World by Trope, including Coming soon Series fans can set a Reminder on. Shorts and Meta ads link to a web landing page that plays the episode up to the Cliffhanger, then hands the viewer to the app on that same Episode. Staff publish everything from an admin CMS.

## User Stories

### Watching
1. As a Viewer opening the app for the first time, I want episode 1 of the Live Series to start playing immediately, so that I'm in the story before I've decided anything.
2. As a first-time Viewer, I want a swipe-up hint over the playing video, so that I know how to get the next Episode.
3. As a Viewer, I want to swipe up to the next Episode and down to the previous one, so that I can binge at my own pace.
4. As a Viewer, I want the next Episode to start automatically when one ends, with a short countdown I can cancel, so that a binge doesn't stall.
5. As a Viewer, I want to see the Series title, "EP 3 of 20", the World and the Trope on the player, so that I know where I am.
6. As a Viewer, I want an Anime | Real toggle at the top of the player, so that I can watch the Cut I prefer.
7. As a Viewer, I want switching Cuts to keep my position in the Episode, so that I don't lose the moment.
8. As a Viewer, I want my Cut choice remembered across Episodes, Series and launches, so that I set it once.
9. As a Viewer, I want an episodes button that opens a sheet of all Episodes with free and locked ones marked and the current one highlighted, so that I can jump around.
10. As a Viewer, I want tapping a Free episode in the sheet to jump straight to it, so that I can rewatch a favourite.
11. As a Viewer, I want the app to reopen at my Resume point, so that I pick up where I left off.
12. As a Viewer, I want to like an Episode and see its like count, so that I can show love for a scene.
13. As a Viewer, I want to save a Series to My List from the player and see a confirmation, so that I can find it later.
14. As a Viewer, I want a Continue watching row with each Series' Resume point, so that I can return to anything I started.
15. As a Viewer, I want to remove a Series from Continue watching, so that the row stays tidy.
16. As a Viewer, I want to share an Episode with a link that opens that exact Episode, so that my friends land on the scene I'm talking about.

### Paywall and Plus
17. As a Viewer without Plus, I want swiping into episode 8 to show a paywall over the blurred frame saying how many Episodes remain and that I vote on every one, so that I know exactly what I'm paying for.
18. As a Viewer, I want the paywall to show one plan, Headcanon Plus at its localised weekly price, with "Cancel anytime · No coins", so that there are no surprises.
19. As a Viewer, I want tapping a Locked episode in the episodes sheet to open the same paywall, so that it behaves consistently.
20. As a Viewer, I want to subscribe through the App Store or Play sheet and have episode 8 start playing as soon as the purchase succeeds, so that the Cliffhanger pays off right away.
21. As a Viewer, I want closing the paywall to return me to episode 7's Cliffhanger without any discount pop-up, so that I can decide later in peace.
22. As a Viewer, I want a cancelled or failed purchase to leave me where I was with a clear message, so that nothing feels broken.
23. As a Viewer who already subscribed, I want Restore purchases on the paywall and in Settings, so that I can get Plus back on a new device.
24. As a Viewer with Plus, I want a subscription screen that shows my renewal or end date and links to the store's manage-subscriptions page, so that I can cancel easily.
25. As a Viewer with Plus, I want every Episode of every Series unlocked, so that Plus is worth it.

### Fan votes
26. As a Viewer, I want a two-option "what happens next" card when an Episode with an open Vote reaches its Cliffhanger, so that I can steer the story.
27. As a Viewer, I want to see the results in place after I vote (percentages, my pick, total Ballots), so that I know how other fans voted.
28. As a Viewer, I want to vote only on Episodes I can watch, so that free Viewers vote on episodes 1–7 and Plus Viewers on all of them.
29. As a Viewer, I want my Ballot counted once and not changeable, so that results are fair.
30. As a Viewer, I want to see a closed Vote's winning Option, so that I know which ending is coming.
31. As a Viewer who voted, I want a notification when the Episode that resolves the Vote Drops, so that I can see if my ending won.

### Discover and reminders
32. As a Viewer, I want a Discover tab listing Series grouped by Trope, so that I can find a story shape I love.
33. As a Viewer, I want each Series card to show its poster, World, Trope and whether it's Live or Coming soon (with a Drop date), so that I know what I can watch now.
34. As a Viewer, I want to open a Series page with its synopsis, fan-fiction label and Episode list, so that I can decide to start it.
35. As a Viewer, I want "Remind me" on a Coming soon Series, with confirmation and a "Reminder set" state, so that I hear when it goes Live.
36. As a Viewer, I want a push notification when a Series I'm reminded about goes Live, so that I can start watching on day one.
37. As a Viewer, I want the app to explain why it wants notifications before the system prompt, and only when I've just done something that needs them (Reminder, Ballot), so that I'm not asked out of nowhere.

### Web to app
38. As someone tapping a Meta ad or a short's link, I want a mobile web page that plays the Free episode immediately, so that the story comes first.
39. As that web visitor, I want playback to stop at the Cliffhanger with a "Continue watching" card that sends me to the app (or the App Store or Play Store if I don't have it), so that I can find out what happens.
40. As a new installer from that page or an ad, I want the app's first launch to open the same Episode I was watching, not episode 1, so that the hand-off feels seamless.
41. As a desktop visitor, I want a QR code to open the Episode on my phone, so that I can keep watching there.
42. As the business, I want Meta Pixel events (PageView, ViewContent, Lead) on the landing page, so that ads can optimise once spend starts.
43. As a Viewer with the app installed, I want Headcanon links to open straight into the app on that Episode, so that I skip the browser.

### Account, settings and trust
44. As a Viewer, I want to watch, like, save, vote and subscribe without creating an account, so that nothing stands between me and the story.
45. As a Viewer, I want to Sign in with Apple to keep my Plus, My List and progress on a new device, so that switching phones loses nothing.
46. As a Viewer, I want Settings with subscription status, Restore, notification preferences, default Cut, help, Terms, Privacy and the fan-fiction notice, so that everything is in one place.
47. As a Viewer, I want a fan-fiction notice saying these are unofficial fan works, unaffiliated with the rights holders, AI-generated, with every character 18 or older, so that I know what I'm watching.
48. As a signed-in Viewer, I want to delete my account from Settings, with a warning that the store subscription must be cancelled separately, so that I control my data.
49. As a Viewer, I want to report an Episode for intellectual property, a character who looks under 18, adult content or "not for me", so that problems get handled.
50. As a rights holder or concerned Viewer, I want reports to reach Staff in a queue, so that takedowns happen fast.

### Staff (admin CMS)
51. As Staff, I want to sign in to an admin CMS, so that publishing isn't done by hand in the database.
52. As Staff, I want to create a Series with title, slug, World, Trope, synopsis, poster, status (Live or Coming soon), Drop date, Free episode count and optional Partner, so that it appears in Discover correctly.
53. As Staff, I want to add Episodes with number, title, Cliffhanger timestamp and Drop time, so that the season runs on schedule.
54. As Staff, I want to upload the Anime and Real Cut of each Episode to Bunny Stream from the CMS, or paste an existing Bunny video ID, so that the video pipeline stays in one place.
55. As Staff, I want each Cut's encoding status (processing, ready, failed) to update on its own, so that I know when an Episode can Drop.
56. As Staff, I want to attach a Vote with two Options to an Episode, see live counts, close it and mark the winning Option, so that fan choices feed the next story sheet.
57. As Staff, I want switching a Series from Coming soon to Live to notify everyone with a Reminder, so that launches get day-one viewers.
58. As Staff, I want a reports queue I can filter by reason and resolve (including taking an Episode down), so that IP complaints are handled.
59. As Staff, I want Partners with a revenue-share percentage, and a report of Plus subscriptions and revenue started from each Series' paywall, so that partner payouts are fair.

## Implementation Decisions

### Repository and modules
- Monorepo with two apps (Laravel Cloud deploys `backend/` as the app root directory): `backend/` (Laravel 13, PHP 8.3, Postgres in production, Filament 5 admin at `/admin`) and `mobile/` (Expo SDK 58, Expo Router, TypeScript). GitHub Actions run each app's checks on changes under its path.
- Backend domain classes live under `app/Domain/{Catalogue,Access,Watching,Votes,Plus,Engagement,Reminders,Trust,Partners}`; vendor integrations under `app/Integrations/{Bunny,RevenueCat,ExpoPush,AppleId}`, each an interface with an HTTP adapter and a fake.
- **`EpisodeAccess` is the one deep module for access.** `EpisodeAccess::for(?Viewer, Episode)` returns *granted* (with the Cuts that are ready), *locked* (with the paywall context: series, episode number, remaining episode count) or *unavailable* (before its Drop, Series not Live, taken down, or no ready Cut). Playback, the web landing page, Ballots, the feed and the episode list all use it. The rule: unavailable if not dropped / not Live / taken down / no ready Cut; else granted if `number <= free_episode_count`; else granted if the Viewer has Plus (`plus_expires_at` in the future); else locked.

### Schema (tables)
- `users`: Staff (Laravel default). `viewers`: uuid PK, `install_id` (unique), `apple_sub` (unique, nullable), `email` (nullable), `preferred_cut` (`anime`|`real`, default `anime`), `plus_expires_at` (nullable), `plus_product_id` (nullable), `plus_will_renew` (bool), `plus_synced_at` (nullable: when the mirrored Plus was current, on RevenueCat's clock, so an older event can't undo it), `merged_into_id` (nullable: the Viewer an anonymous Viewer merged into after Sign in with Apple), `apple_refresh_token` (nullable, encrypted with `APP_KEY`: Apple's refresh token, revoked on `DELETE /me`), soft deletes. Viewers authenticate with Sanctum personal access tokens.
- `partners`: name, handle, `revenue_share_percent`.
- `series`: slug (unique), title, world, trope (enum: `enemies_to_lovers`, `found_family`, `love_triangle`, `rivals_to_partners`, `haunted_au`, `crossover_what_if`), synopsis, poster_path, status (`live`|`coming_soon`), `drops_at` (nullable), `free_episode_count` (default 7), `partner_id` (nullable), `sort_order`, `adult_characters_confirmed_at` (nullable: Staff confirmed every character is 18+) and `ai_generated_disclosed_at` (nullable: Staff ticked "Includes AI-generated content"). A Series can't be Live without both.
- `episodes`: series_id, number (unique per series), title, `cliffhanger_at_seconds`, `drops_at`, `taken_down_at` (nullable).
- `cuts`: episode_id, kind (`anime`|`real`, unique per episode), `bunny_video_id`, status (`processing`|`ready`|`failed`), `duration_seconds`, `status_changed_at` (so an older Bunny event can't undo a newer status).
- `watch_progress`: viewer_id, episode_id (unique pair), `position_seconds`, `completed_at`, `updated_at`; Continue watching derives each Series' latest row; `hidden_series` (viewer_id, series_id unique, `hidden_at`) for removal from Continue watching.
- `likes` (viewer_id, episode_id unique), `saved_series` (viewer_id, series_id unique), `reminders` (viewer_id, series_id unique), `push_tokens` (viewer_id, token unique, platform).
- `votes`: episode_id (unique), question, `closes_at`, `closed_at`, `winning_option_id`, `resolved_by_episode_id` (nullable: the Episode whose Drop triggers "your ending dropped"), `voters_notified_at` (nullable: when its voters were told). `vote_options`: vote_id, position (1|2), label. `ballots`: vote_id, viewer_id (unique pair), option_id.
- `reports`: viewer_id, episode_id, reason (`intellectual_property`|`looks_under_18`|`adult_content`|`not_for_me`|`other`), details, status (`open`|`resolved`|`dismissed`), resolved_by, resolved_at.
- `plus_events`: RevenueCat webhook log: event id (unique, for idempotency), type, viewer_id, product_id, price_in_usd, `paywall_series_id`, `environment` (`PRODUCTION`|`SANDBOX`; the revenue report counts production only), occurred_at, raw payload.

### API contract (`/api/v1`, JSON, snake_case, Bearer token unless noted)
- `POST /viewers` (no auth) `{install_id, platform}` → `201 {viewer: Viewer, token}`. Idempotent per install_id: a repeat call returns the same Viewer with a new token.
- `GET /me` → `{viewer: Viewer}`; `PATCH /me` `{preferred_cut}`; `DELETE /me` → 204 (soft-deletes, revokes tokens, anonymises).
- `POST /auth/apple` `{identity_token, authorization_code?}` → `{viewer, token}`. Verifies the token with Apple's JWKS (adapter). If the Apple identity is already linked to another Viewer, that Viewer wins: the current anonymous Viewer's likes, saves, progress and Ballots merge into it where they don't conflict. With the Sign in with Apple key configured, `authorization_code` is exchanged at Apple's `/auth/token` for a refresh token, which `DELETE /me` sends to `/auth/revoke`; without the key, or if Apple refuses, sign-in and deletion go ahead.
- `POST /auth/sign-out` → 204: revokes the token the request used; the account stays signed in on other phones.
- `POST /me/plus/refresh` → `{viewer}` after pulling the Viewer's status from RevenueCat's REST API.
- `GET /feed?from_episode={id}` → `{items: FeedItem[]}`: Episodes of the Viewer's current Series in number order, starting at the Resume point (or `from_episode`), including Locked episodes (flagged), up to 20. Default Series: the most recently watched Live one, else the first Live Series by `sort_order`. A `from_episode` that is unknown, before its Drop or of a Series that isn't Live is ignored.
- `GET /discover` → `{sections: [{trope, label, series: SeriesCard[]}]}` (only tropes with Series; Live before Coming soon).
- `GET /series/{slug}` → `{series: SeriesDetail, episodes: EpisodeSummary[]}`.
- `POST /episodes/{id}/playback` `{cut}` → `200 {url, expires_at, cut, available_cuts, cliffhanger_at_seconds, resume_at_seconds}` | `402 {paywall: Paywall}` | `404`. The URL is a Bunny token-signed HLS playlist that's valid for 6 hours.
- `PUT /episodes/{id}/progress` `{position_seconds, completed}` → 204. `PUT|DELETE /episodes/{id}/like` → `{liked, like_count}`.
- `PUT|DELETE /series/{id}/save` → `{saved}`; `GET /my-list` → `{series: SeriesCard[]}`; `GET /continue-watching` → `{items: [{series: SeriesCard, episode: EpisodeSummary, position_seconds}]}`; `DELETE /continue-watching/{series_id}` → 204.
- `GET /episodes/{id}/vote` → `{vote: Vote|null}`; `POST /votes/{id}/ballots` `{option_id}` → `201 {vote}` | `403` (no Episode access) | `409` (already voted) | `422` (closed).
- `PUT|DELETE /series/{id}/reminder` → `{reminded}`; `PUT /push-tokens` `{token, platform}` → 204; `DELETE /push-tokens/{token}` → 204.
- `POST /episodes/{id}/reports` `{reason, details?}` → 201.
- `POST /webhooks/revenuecat` (Authorization header must equal `REVENUECAT_WEBHOOK_AUTH`); `POST /webhooks/bunny` (verifies `X-BunnyStream-Signature`, an HMAC-SHA256 of the raw body keyed with `BUNNY_STREAM_READONLY_API_KEY`). Both idempotent.
- Shapes: `Viewer {id, preferred_cut, has_plus, plus_expires_at, plus_will_renew, signed_in}`. `SeriesCard {id, slug, title, world, trope, trope_label, status, drops_at, poster_url, episode_count, free_episode_count, saved, reminded}`. `SeriesDetail = SeriesCard + {synopsis, partner_name}`. `EpisodeSummary {id, number, title, access: "granted"|"locked"|"unavailable", progress_seconds, completed, frame_url}`, where `frame_url` is null unless Locked: a Bunny thumbnail signed for that one file, which the paywall blurs. `FeedItem {episode: EpisodeSummary, series: SeriesCard, episode_count, like_count, liked, share_url, poster_url, has_vote, voted_for_this}`, where `voted_for_this` says the Episode resolves a closed Vote whose winning Option is the Viewer's Ballot. `Paywall {series_id, series_title, episode_number, remaining_episode_count}`. `Vote {id, question, status: "open"|"closed", closes_at, options: [{id, label, ballot_count?, percent?}], my_option_id, total_ballots?, winning_option_id, next_episode_drops_at}`: counts and percents appear only once the Viewer has voted or the Vote is closed; `next_episode_drops_at` is the Drop of the Series' next scheduled Episode, or null.

### Web landing and links (served by the backend)
- `GET /s/{slug}/e/{number}`: server-rendered page. For a *granted* (free) Episode it plays the Viewer's default Cut via hls.js and pauses at `cliffhanger_at_seconds`, then shows the "Continue watching" card (app icon, Series title, CTA). For a Locked episode it shows the poster and the card straight away. The CTA is a universal link to the same path, which falls back to the store URL on non-installs. Safari never opens a link to the page's own domain in the app, so the iPhone CTA links to the same path on the app link host (`APP_LINK_CTA_HOST`, optional), which the app also claims; a browser that reaches `/s/...` there has no app and is redirected to its store (a desktop to the landing page). Without that host, the iPhone CTA is `APP_STORE_URL`, and Safari's Smart App Banner (`apple-itunes-app`) offers "Open". Desktop visitors see a QR code of the URL. Meta Pixel (PageView on load, ViewContent on play, Lead on CTA) loads only if `META_PIXEL_ID` is set. Open Graph tags use the poster.
- `GET /.well-known/apple-app-site-association` and `GET /.well-known/assetlinks.json` are generated from env (`APPLE_TEAM_ID`, `IOS_BUNDLE_ID`, `ANDROID_PACKAGE`, `ANDROID_SHA256_CERT_FINGERPRINTS`) and cover `/s/*`, on every host the backend serves (the app link host too).
- `GET /` is a Headcanon home page: the name, a button for each store URL that is set, and the fan-fiction notice. `GET /terms`, `/privacy` and `/support` are the legal pages and the help page, which shows `SUPPORT_EMAIL`. None of these pages starts a session.
- `share_url` = `{APP_URL}/s/{slug}/e/{number}`. In the app, the same path opens the feed at that Episode. Deferred deep linking after a fresh install uses the Meta SDK's deferred app link, enabled only when `FACEBOOK_APP_ID` is configured. Without it, first launch falls back to the normal cold open.

### Integrations
- **Bunny Stream adapter**: `createVideo(title) → guid`, `upload(guid, stream)`, `signedPlaylistUrl(guid, ttl) → url`, `thumbnailUrl(guid)`, plus webhook parsing to a Cut status. Token signing follows Bunny's token authentication with a `token_path` covering `/{guid}/`, so segments and child playlists are authorised too. The thumbnail instead carries a token for that one file (query form, no `token_path`), so it can't open the playlist. Env: `BUNNY_STREAM_LIBRARY_ID`, `BUNNY_STREAM_API_KEY`, `BUNNY_STREAM_READONLY_API_KEY`, `BUNNY_STREAM_CDN_HOST`, `BUNNY_STREAM_TOKEN_KEY`. The exact signing algorithms and webhook status codes are in `.scratch/headcanon/notes/vendor-research.md`.
- **RevenueCat**: the entitlement id is `plus` (`REVENUECAT_ENTITLEMENT_ID`), the app user id is the Viewer UUID, and `REVENUECAT_SECRET_API_KEY` is for REST refresh. The webhook maps INITIAL_PURCHASE, RENEWAL, UNCANCELLATION, PRODUCT_CHANGE, SUBSCRIPTION_EXTENDED, CANCELLATION (sets will_renew false), EXPIRATION and BILLING_ISSUE onto the Viewer's `plus_*` fields and logs them to `plus_events`. A TRANSFER refreshes every Viewer on both sides from the REST API. An App User ID whose Viewer merged into another stands for the survivor (`merged_into_id`, followed to its end), and a Viewer with several App User IDs is refreshed from the REST API rather than mirrored from one id's event. The app sets the subscriber attribute `paywall_series` (the Series id) before purchase, and the webhook stores it as `paywall_series_id`.
- **Expo push**: an adapter that sends batches to Expo's push API (`EXPO_ACCESS_TOKEN` optional). It's triggered by queued jobs when a Series goes Live (Reminder holders) and when an Episode Drops that resolves a Vote (Ballot holders: "Your ending dropped").
- **Apple ID**: an adapter that verifies identity tokens against Apple's JWKS (audience `IOS_BUNDLE_ID`), and, with the Sign in with Apple key (`APPLE_TEAM_ID`, `APPLE_SIGN_IN_KEY_ID`, `APPLE_SIGN_IN_PRIVATE_KEY`, all optional), exchanges authorization codes and revokes refresh tokens through Apple's REST API with an ES256 client secret.

### Mobile app
- Routes: `(tabs)/index` (For You feed), `(tabs)/discover`, `series/[slug]`, `s/[slug]/e/[number]` (deep link → feed at that Episode), `paywall` (modal), `settings/index`, `settings/subscription`, `settings/notice` (fan-fiction notice), `my-list`, `episode/[id]` (opens a tapped "Your ending dropped" push in the feed), `more` (the rail's More sheet, which holds Report episode), sheets for the episodes list, report, sign-in and the notification primer. The sign-in sheet also opens once after a purchase, on iOS, for a Viewer who isn't signed in.
- Boundaries behind React context providers with fakes: `api` (SDK-style typed client, base URL `EXPO_PUBLIC_API_URL`, bearer token from secure storage, re-registers on 401), `purchases` (react-native-purchases: configure with the Viewer UUID, current offering, purchase, restore, management URL), `player` (expo-video wrapper: load URL, play/pause, position, end and Cliffhanger events), `push` (expo-notifications permission and token), `storage` (expo-secure-store), `links` (initial URL + Meta deferred link).
- The feed is a vertical paging list. One active player at a time, the next Episode's playback URL is pre-fetched, and auto-advance runs a 3-second countdown pill. When it lands on a *locked* item, the feed pushes the paywall modal instead of playing. After a successful purchase: `POST /me/plus/refresh`, then retry playback, then play.
- The Vote card appears when the player passes `cliffhanger_at_seconds` on an Episode with an open Vote (or at the end if the Cliffhanger is the final second). Results render in place.
- Env: `EXPO_PUBLIC_API_URL`, `EXPO_PUBLIC_LINK_HOST`, `EXPO_PUBLIC_LINK_CTA_HOST` (optional: the backend's `APP_LINK_CTA_HOST`, claimed for `/s/*` too), `EXPO_PUBLIC_REVENUECAT_IOS_KEY`, `EXPO_PUBLIC_REVENUECAT_ANDROID_KEY`, `EXPO_PUBLIC_FACEBOOK_APP_ID`, `EXPO_PUBLIC_FACEBOOK_CLIENT_TOKEN`; bundle ids in `app.config.ts`.

### Admin CMS (Filament 5)
- Resources: Series (with an Episodes relation manager; each Episode has Cut fields for Anime and Real with "upload to Bunny" and "paste Bunny ID"), Votes (Options, live counts, close and pick winner, link to the resolving Episode), Reports (queue, filters, resolve, dismiss, take Episode down; the Episodes relation manager can put it back up), Partners, Viewers (read-only lookup by id: Plus, Apple sign-in, created and deleted). A Partner revenue page sums `plus_events` by `paywall_series_id` → Partner, with a CSV export of each table. The Series form has "Every character is 18 or older" and "Includes AI-generated content" boxes, both required to go Live.
- Uploads go to a temporary disk, then a queued job streams them to Bunny. The Bunny webhook flips the Cut status.
- Seeders create the playbook's slate: Miss Malfoid (Harry Potter, Enemies to lovers, Live, 20 Episodes using the season table from the story sheet, Votes on episodes 1–7), and Coming soon Series for Supernatural, The Vampire Diaries, Sherlock Holmes, Insidious and a Marvel what-if.

## Testing Decisions

### Testing seams (agreed)
1. **Backend HTTP API** (`/api/v1`, `/s/...`, `/.well-known/...`, webhooks). Pest feature tests call endpoints as a Viewer would and assert on responses. Bunny, RevenueCat, Expo push and Apple ID are swapped for their fakes at the container binding, and the clock is frozen. *Catches:* access rules, paywall, votes, webhooks, links. *Misses:* real vendor wire formats (each HTTP adapter gets a narrow test against recorded fixture payloads).
2. **Admin CMS**: Filament/Livewire tests for the Staff journeys that carry business rules (publishing a Series, Episodes and Cuts; closing a Vote; resolving a Report; going Live triggers Reminder pushes). *Misses:* layout.
3. **Mobile screens**: jest-expo and React Native Testing Library rendering whole screens inside the provider tree with fake `api`, `purchases`, `player`, `push`, `storage` and `links`. *Catches:* flows (cold open, paywall → purchase → play, vote → results, deep link → episode). *Misses:* native video and store behaviour, which needs device QA.

What makes a good test here: it describes behaviour in glossary terms ("a Viewer without Plus is shown the paywall at the Paywall point"), uses only the seam's public interface, and takes expected values from the spec or a literal, never recomputed the way the code computes them.

## Out of Scope
- Coins, per-episode pricing, auto-unlock, exit offers and discounts (ADR 0004).
- Comments, creator profiles, user-generated uploads, search.
- In-app ad buying or the Meta Ads MCP setup. Ads are run outside the app.
- Generating Episodes (story sheets, shot lists, Seedance calls). Staff upload finished Cuts.
- Partner payouts (only the report is in scope), localisation beyond English, tablet and TV layouts, offline downloads.

## Further Notes
- Every character in every Series must be 18 or older. The Series form requires Staff to tick that confirmation before publishing.
- The fan-fiction notice ("Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.") appears on every Series page and on the web landing page.
- Prices on the paywall come from the store via RevenueCat (localised). The $8.99 in copy is the US default and must match the product configured in App Store Connect and Play Console.
