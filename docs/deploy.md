# Deploying Headcanon

This is the go-live runbook: how each service is set up, and why. The values it needs are collected by the setup wizard, which walks you through each dashboard in the order below:

```sh
scripts/setup-wizard.sh
```

The wizard writes Laravel Cloud's variables to `backend/.env.laravel-cloud` and the app's to `mobile/.env`. Both files are gitignored. In its last stage it hands you the Laravel Cloud variables to paste, and pushes the app's values to EAS. You can stop it with Ctrl-C and run it again: it offers every saved value as the default, so you press Enter through the stages you've finished. CI reads no secrets, so the wizard sets no GitHub secrets.

Some steps can't all happen in one pass. Google Play only accepts a subscription after a build that uses Play Billing has been uploaded, and the Android signing fingerprint only exists after that upload. So the usual path is: run the wizard, make the first builds, upload them, then run the wizard again to fill in what was skipped.

Where this page names a dashboard menu that hasn't been checked against the vendor's current UI, it says so. If a label differs, the vendor's docs win.

## Order of work

1. [Laravel Cloud](#laravel-cloud): the backend app, its database, queue worker and scheduler, and its public URL.
2. [Bunny Stream](#bunny-stream): the video library, token authentication and the webhook.
3. [RevenueCat](#revenuecat): the apps, the `plus` entitlement, the product, the offering and the webhook.
4. [Apple](#apple): the App ID, the App Store Connect app and the weekly subscription.
5. [Google Play](#google-play): the app, the weekly subscription and the signing fingerprints.
6. [Meta](#meta): the Pixel and the Facebook app (optional until ads run).
7. [Expo and EAS](#mobile-builds-eas): the EAS project, and the [push credentials](#push-credentials) (an APNs key, and a Firebase project for FCM).
8. Write the environment to Laravel Cloud and EAS, then do the [first builds](#first-builds) and the [smoke test](#smoke-test).

## Laravel Cloud

The backend (`backend/`) runs as one Laravel Cloud application: the API under `/api/v1`, the Filament admin at `/admin`, the web landing pages and the webhooks. The mobile app isn't deployed here.

### Create the application

- Dashboard → **New application** → GitHub → repository **TayoAki/VerticalDrama-**. Name it `headcanon` and pick a region near your viewers. The database must be in the same region.
- **Root directory: `backend`.** When Cloud detects a monorepo, it lists the repository's top-level directories: choose `backend`. Every build, command and background process then runs there. The root directory is set only when the application is created. If Cloud doesn't ask, delete the application and create it with the [CLI](https://cloud.laravel.com/docs/api/cli) instead, from the repository root:

  ```sh
  composer global require laravel/cloud-cli
  cloud auth
  cloud ship --name=headcanon --root-directory=backend
  ```

  `ship` prompts for the region, the database (choose Serverless Postgres) and a queue worker (choose `worker`, which runs `queue:work` on the app with the `database` connection).
- **PHP**: 8.3 or newer (environment → General settings). Laravel 13 needs 8.3.
- **Node**: the build runs Vite 8, which needs Node 20.19+ or 22.12+. If General settings offers a Node.js version, choose 22. We haven't checked whether it's offered for Laravel apps.

### Database

On the infrastructure canvas: **Add database** → **Laravel Serverless Postgres**, in the same region. Attaching it injects `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` and `DB_DATABASE`, so don't set those yourself. Custom variables override injected ones.

- If you see "too many connections", point `DB_HOST` at the pooler: add `-pooler` to the first part of the host name (`ep-xxx.us-east-2.pg.laravel.cloud` → `ep-xxx-pooler.us-east-2.pg.laravel.cloud`) and set it as a custom variable.
- The database can scale to zero. That saves money, but the first query after a sleep waits for it to wake. Turn it off, or give it a long timeout, before ad spend starts.

### App cluster: workers and the scheduler

Click the App cluster on the canvas:

- **Scheduler: on. It's required.** Cloud runs `schedule:run` every minute. `routes/console.php` schedules `votes:notify-ending-dropped` every minute: an Episode Drops at its `drops_at` with nothing saved, so this is how the backend notices that the Episode resolving a Vote has dropped and sends "Your ending dropped". With the Scheduler off, those pushes never go out. The task is `withoutOverlapping()->onOneServer()`, so it's already safe with more replicas; give any later scheduled task `onOneServer()` too.
- **Background processes → New background process → Queue worker**, 1 process. **It's required.** It runs `queue:work` on the `database` connection (`QUEUE_CONNECTION=database`). Each process runs on every replica. Cloud restarts workers after each deploy, so no deploy command does it. Queued jobs send every push (`SendGoLiveReminders` when Staff switch a Series to Live, `SendEndingDropped`, and `CheckPushReceipts` 15 minutes later to forget uninstalled devices), stream uploaded Cuts to Bunny, and so on. Without the worker, a Series goes Live and nobody hears.
- **Scale to zero: off.** Queued jobs don't wake a sleeping environment, so with it on, pushes and uploads would wait for the next web request.
- **Replicas: one, for now.** Each replica has its own ephemeral disk, which every deploy resets. While Cut uploads go to a local temporary disk before the queued job streams them to Bunny (ticket 02), the web request and the worker must share a replica. To scale out, attach **Laravel Object Storage** (it injects `FILESYSTEM_DISK` and S3 credentials, and needs `league/flysystem-aws-s3-v3`) and put the upload disks there: name its disk in `CUT_UPLOADS_DISK` (where uploaded Cuts wait for the queued job) and `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK` (Livewire's in-progress uploads). Series posters are on the `public` disk for now, so on Cloud they don't survive a deploy either; move them to Object Storage or Bunny Storage before launch.

Managed queues (`QUEUE_CONNECTION=cloud`) would replace the worker process and scale on their own. They need the `aws/aws-sdk-php` package. Our explicit `QUEUE_CONNECTION=database` overrides the value Cloud injects for a managed queue, so remove it if you switch.

### Build and deploy commands

Environment → Settings → **Deployments**:

Build command:

```sh
composer install --no-dev --optimize-autoloader
npm ci --no-audit
npm run build
php artisan optimize
```

(or the same commands on one line, joined with `&&`).

- `npm ci && npm run build` compiles `resources/css` and `resources/js` with Vite: the welcome page, and the web landing page (`/s/{slug}/e/{number}`), whose player bundles **hls.js** from npm. Without the build the landing page has no player. hls.js loads only in browsers that can't play HLS themselves (Safari, and current Chrome, can). `backend/package-lock.json` is committed so `npm ci` is reproducible.
- `php artisan optimize` caches config, routes, views, events, Blade icons and Filament's components into the build, as Laravel Cloud recommends. Config is cached at build time, so a changed variable needs a redeploy (Cloud asks for one anyway).
- Filament's assets are published by `php artisan filament:upgrade`, which runs from Composer's `post-autoload-dump` script during `composer install`.

Deploy command:

```sh
php artisan migrate --force
```

Don't add `queue:restart`, `storage:link` or `optimize:clear`: Cloud restarts workers itself, and deploy commands can't change the filesystem.

### Domain and `APP_URL`

The first green deploy gives the environment a free `*.laravel.cloud` domain. Add your own under **Domains**: Cloud walks you through DNS and issues the certificate. `APP_URL` must be that final URL, with no trailing slash. Share links (`{APP_URL}/s/{slug}/e/{number}`), the webhook URLs and the universal-link files are all built from it. Changing the domain later breaks links people have shared and needs a new app build, so choose the final domain before launch.

### Environment variables

Environment → Settings → **Environment variables**. Paste the contents of `backend/.env.laravel-cloud` (the wizard copies it to your clipboard), save, and redeploy. Every value is single-quoted, which Cloud's editor reads as literal text, so a `$` in a password survives. [Environment variables](#environment-variables) below lists every variable and where its production value comes from.

### First Staff member

After the deploy with the variables: environment → **Commands** → **Open console**, then:

```sh
php artisan db:seed --class=StaffSeeder --force
```

It creates (or updates) the Staff member named by `ADMIN_EMAIL` and `ADMIN_PASSWORD`. Sign in at `{APP_URL}/admin`. `ADMIN_PASSWORD` is only read by this seeder, so you can delete it from the environment afterwards. A plain `db:seed` would also run any content seeders that later tickets add.

## Bunny Stream

Every Cut is a video in one Bunny Stream library, served as HLS from the library's CDN (ADR 0002).

| Setting | Value |
| --- | --- |
| Library | Dashboard → Delivery → Stream → **Add Video Library**, named Headcanon. Storage regions can't be removed once added. |
| `BUNNY_STREAM_LIBRARY_ID`, `BUNNY_STREAM_CDN_HOST`, `BUNNY_STREAM_API_KEY`, `BUNNY_STREAM_READONLY_API_KEY` | The library's **API** tab. The CDN host has no `https://`, e.g. `vz-xxxxxxxx-xxx.b-cdn.net`. |
| Webhook URL | `{APP_URL}/api/v1/webhooks/bunny`. Bunny's docs only say it's set on the library; we believe the field is on the API tab. |
| CDN token authentication | **On** (library → Security). It works at the pull-zone level, and its key is `BUNNY_STREAM_TOKEN_KEY`: the library's pull zone (named `vz-…`) → Security → Token Authentication → URL token authentication key. |
| Embed view token authentication | **On**. We never use Bunny's player, and this stops its embed page playing a Locked episode for anyone who knows the video id. |
| Block direct URL file access, Allowed domains | Off, and empty. The app's requests carry no referrer, so either would make playback fail with 403. |
| MediaCage DRM | Off. It needs Bunny's own player. |
| CORS headers | The pull zone → Headers: CORS on, with `m3u8` and `ts` among its file extensions. The web landing page plays Free episodes with hls.js in browsers without native HLS, and hls.js fetches the playlists and segments from your domain. Native players (the app, Safari) don't need CORS. We haven't checked Bunny's default extension list for Stream pull zones. |

How the backend uses them:

- Playback URLs are signed with Bunny's advanced token authentication in path form, with `token_path=/{guid}/`, so child playlists and segments inherit the token. They expire after 6 hours. The algorithm is in `.scratch/headcanon/notes/vendor-research.md`.
- A Locked episode's frame (`frame_url`, which the paywall blurs) is the video's `thumbnail.jpg` with a token for that one file, in the query form without `token_path`: its signature covers only that path and the expiry, so it can't open the playlist.
- The web landing page signs a playlist only for a Free episode. For a Locked one it signs nothing and shows the Series poster.
- The webhook is signed: `X-BunnyStream-Signature` is the hex HMAC-SHA256 of the raw body, keyed with the **Read-Only API key**. If you rotate that key, update `BUNNY_STREAM_READONLY_API_KEY` at the same time, or every webhook fails. Status 3 (finished) and 4 (first resolution finished) mark a Cut ready, and 5 marks it failed.

## RevenueCat

RevenueCat is the source of truth for Plus (ADR 0003). The app user ID is the Viewer's UUID, and the paywall sets the `paywall_series` subscriber attribute. **Webhooks need RevenueCat's Pro plan.**

| What | Identifier |
| --- | --- |
| Project | Headcanon |
| App Store app | bundle id `IOS_BUNDLE_ID` (default `com.headcanon.app`). Its public SDK key (`appl_…`) is `EXPO_PUBLIC_REVENUECAT_IOS_KEY`. |
| Play Store app | package `ANDROID_PACKAGE` (default `com.headcanon.app`). Its public SDK key (`goog_…`) is `EXPO_PUBLIC_REVENUECAT_ANDROID_KEY`. |
| Entitlement | `plus` (`REVENUECAT_ENTITLEMENT_ID`) |
| App Store product | `headcanon_plus_weekly`, attached to `plus` |
| Play Store product | `headcanon_plus_weekly:weekly` (subscription `headcanon_plus_weekly`, base plan `weekly`), attached to `plus` |
| Offering | `default`, the current offering, with one Weekly package (`$rc_weekly`) holding both products |
| Webhook | `{APP_URL}/api/v1/webhooks/revenuecat` |

- **Apps**: Apps → **+ New**. The App Store app needs the **In-App Purchase key** (.p8) and its Issuer ID ([Apple](#apple) step 6). Without it, RevenueCat can't record StoreKit 2 purchases. The Play Store app needs **service account credentials** ([Google Play](#google-play)). RevenueCat also recommends store server notifications: the App Store app's settings show a URL to paste into App Store Connect → your app → App Information → App Store Server Notifications, and Google's real-time developer notifications are covered in RevenueCat's Play guide.
- **Products** are added on each store's tab under Product catalog → Products, by store product identifier. They can be added before the store products exist, and show a warning until they do.
- **Secret API key** (`REVENUECAT_SECRET_API_KEY`): API keys → **+ New secret API key**, named Headcanon backend, with API version **V1**. It starts `sk_`. The backend calls REST API v1's Get or Create Customer, `GET https://api.revenuecat.com/v1/subscribers/{viewer uuid}`, to refresh a Viewer's Plus right after a purchase or restore (`POST /me/plus/refresh`) and after a `TRANSFER` webhook. That one call returns the `plus` entitlement by its identifier, with its expiry, any billing grace period and the subscription's renewal status. API v2 would need the project id, the entitlement's internal id and a second call for renewal, and a v2 key doesn't work with v1 (nor a v1 key with v2). If you rotate the key, update the variable at the same time, or refreshes answer 503 until you do.
- **Restore behavior**: Project settings → keep **Transfer to new App User ID** (the default for new projects; we haven't checked the menu's exact place). A Viewer on a new phone is a new anonymous Viewer, so Restore must move the purchase to that Viewer's id. RevenueCat then sends a `TRANSFER` webhook, and the backend refreshes both Viewers from the REST API. The same setting moves Plus after Sign in with Apple merges a phone's anonymous Viewer into the account's: the app logs RevenueCat in as the surviving Viewer and calls `syncPurchases()` (no store prompt). Until that lands, the backend's refresh also asks RevenueCat about every Viewer merged into this one and keeps the longest Plus.
- **Webhook**: Integrations → Webhooks → **Add new configuration**. Set the URL above. Set the Authorization header to `REVENUECAT_WEBHOOK_AUTH` exactly (the wizard generates it): the backend compares the whole header value. Send events for **both production and sandbox** purchases, since App Review and TestFlight testers buy in the sandbox. Send them for all apps. Then use **Send test event** and check for a 200.

How the backend reads the webhook (`RecordPlusEvent`):

- An event is handled once, by its `id`: retries reuse it. Every event except `TEST` is logged to `plus_events`, with its type, product, USD `price` (negative for a refund), `environment` and the `paywall_series` attribute as `paywall_series_id`. The CMS's **Partner revenue** page sums the `PRODUCTION` rows by `paywall_series_id` and the Series' Partner, for whole UTC days by `occurred_at` (RevenueCat's `event_timestamp_ms`). Its revenue is RevenueCat's gross USD `price`, before store fees and taxes, so it won't match the store payouts or RevenueCat's proceeds charts.
- Events for a product attached to `plus` set the Viewer's `plus_expires_at` from `expiration_at_ms`. `INITIAL_PURCHASE`, `RENEWAL`, `UNCANCELLATION`, `PRODUCT_CHANGE` and `SUBSCRIPTION_EXTENDED` mean it renews. `CANCELLATION` (a refund too, whose expiry RevenueCat moves to the refund) and `EXPIRATION` mean it doesn't. `BILLING_ISSUE` keeps Plus until `grace_period_expiration_at_ms`, if the store gives a grace period, and marks it as not renewing. Other types are only logged.
- The Viewer is every Viewer among `app_user_id`, `aliases` and `original_app_user_id`, so a purchase made while RevenueCat knew the customer by an anonymous id (`$RCAnonymousID:…`) still finds its Viewer.
- An event generated before the state a Viewer already mirrors (a later event, or a REST refresh) is logged and ignored, so a late retry can't undo a newer change.
- A `TRANSFER` that can't be refreshed because the REST API is down answers 503, so RevenueCat retries it.

## Apple

1. **Team ID** (`APPLE_TEAM_ID`): developer.apple.com → Account → Membership details. It's 10 characters.
2. **App ID**: Certificates, IDs & Profiles → Identifiers → **+** → App IDs → App. Use an explicit bundle id, `IOS_BUNDLE_ID`, with the **Sign in with Apple** (ticket 10) and **Associated Domains** (ticket 08) capabilities. EAS Build can also register the App ID and sync capabilities from the app config on the first build, so doing it by hand is optional.
3. **App Store Connect app**: Apps → **+** → New App: iOS, name Headcanon, the bundle id, SKU `headcanon`.
4. **Agreements**: the Paid Apps agreement, tax and banking must be complete before subscriptions can be sold or tested. Newer layouts call this section Business; older ones call it Agreements, Tax, and Banking.
5. **Subscription**: your app → Subscriptions (under Monetization; Features in older layouts). Create a subscription group **Headcanon Plus**, then a subscription:
   - Product ID `headcanon_plus_weekly`, duration **1 week**, price **$8.99** in the US (other countries follow Apple's price equalisation).
   - A display name and description, and a review screenshot of the paywall.
   - **No introductory or promotional offers** (ADR 0004). Submit the subscription with the first app version.
6. **In-App Purchase key** for RevenueCat: Users and Access → Integrations → In-App Purchase → generate a key and download the .p8 (it can only be downloaded once). Upload it, with the Issuer ID, in RevenueCat → the App Store app → In-app purchase key configuration.
7. **`APP_STORE_URL`**: `https://apps.apple.com/app/id{Apple ID}`, where the Apple ID is the number under your app → App Information.
8. **URLs for App Store Connect**: the Support URL is `{APP_URL}/support` and the Privacy Policy URL is `{APP_URL}/privacy` (the app's Help row and paywall open the same pages). **The text of `/terms` and `/privacy` is a marked placeholder** (`backend/resources/views/legal/`): have it reviewed, fill in every [bracketed] part and remove the placeholder notice (`:placeholder="true"`) before submitting.

Signing in needs no key of its own: the backend checks identity tokens against Apple's public keys (`https://appleid.apple.com/auth/keys`, cached for a day) with `IOS_BUNDLE_ID` as the audience.

9. **Sign in with Apple key** (`APPLE_SIGN_IN_KEY_ID`, `APPLE_SIGN_IN_PRIVATE_KEY`), so that deleting an account revokes its Sign in with Apple, as Apple's account-deletion guidance asks: Certificates, IDs & Profiles → Keys → **+** → tick **Sign in with Apple** → Configure → the primary App ID `IOS_BUNDLE_ID` → Register. Copy the Key ID and download the `.p8` (it can only be downloaded once). Put the file's contents in `APPLE_SIGN_IN_PRIVATE_KEY` on one line, with `\n` for each line break (wizard stage 4 does this). With the key and `APPLE_TEAM_ID`, `POST /auth/apple` exchanges the app's `authorization_code` at Apple's `/auth/token` for a refresh token, stored encrypted with `APP_KEY` (`viewers.apple_refresh_token`), and `DELETE /me` sends it to `/auth/revoke`. Each request is signed with a five-minute client secret (an ES256 JWT from the key). Without the key, both steps are skipped; if Apple refuses or is down, sign-in and deletion go ahead and the backend logs a warning. Rotating `APP_KEY` makes stored refresh tokens unreadable, so keep it.

App Review will look for: a paywall that states the price and that it renews weekly, Terms and Privacy links, Restore purchases, and in-app account deletion for signed-in Viewers (ADR 0005).

## Google Play

1. **Create the app** in Play Console: name Headcanon, App, **Free** (Plus is an in-app subscription), then accept the declarations.
2. **The first upload is manual.** Play takes the package name from the first app bundle you upload, so the build must use `ANDROID_PACKAGE`. EAS Submit can't make the very first upload: upload the first production `.aab` by hand to **Internal testing** ([First builds](#first-builds)).
3. **Subscription**: Play only offers subscriptions once a build that uses Play Billing has been uploaded. The app's `react-native-purchases` adds the billing permission (`com.android.vending.BILLING`) to every Android build, so upload a build first ([First builds](#first-builds)), then create the product. Then go to Monetize with Play → Products → Subscriptions → **Create subscription**:
   - Product ID `headcanon_plus_weekly`, name Headcanon Plus.
   - Base plan ID `weekly`: auto-renewing, billing period **1 week**, **$8.99** in the US. **Activate** it. No offers (ADR 0004).

   A Play product ID can never be reused, even after deletion. RevenueCat names the product `headcanon_plus_weekly:weekly`.
4. **Signing fingerprints** (`ANDROID_SHA256_CERT_FINGERPRINTS`, for `/.well-known/assetlinks.json`), comma-separated:
   - the **app signing key** certificate's SHA-256, shown after the first upload under App integrity → App signing (under Test and release in newer layouts), and
   - the **upload key** certificate's SHA-256 from `eas credentials -p android`, so internal builds installed outside Play open links too.
5. **Service accounts**:
   - RevenueCat needs one to read purchases. Follow [RevenueCat's guide](https://www.revenuecat.com/docs/service-credentials/creating-play-service-credentials) (Google Cloud service account, JSON key, Play Console → Users and permissions) and upload the JSON in RevenueCat → the Play Store app. New credentials can take a while to start working.
   - EAS Submit needs one with release permissions. It can be the same account. Upload its key with `eas credentials -p android` → Google Service Account.
6. **`PLAY_STORE_URL`**: `https://play.google.com/store/apps/details?id={ANDROID_PACKAGE}`.

## Meta

Both are optional until ads run.

- **`META_PIXEL_ID`**: Events Manager → Data sources → your Pixel → Pixel ID. The landing page loads the Pixel only when it's set: PageView on load, ViewContent when the Episode starts playing, and Lead when the visitor taps "Watch in the app".
- **`EXPO_PUBLIC_FACEBOOK_APP_ID`** and **`EXPO_PUBLIC_FACEBOOK_CLIENT_TOKEN`**: developers.facebook.com → your app → App settings → Basic → App ID, and App settings → Advanced → Client token. Add the iOS (bundle id) and Android (package) platforms under App settings → Basic. These menu labels haven't been checked against Meta's current dashboard.
- **What the App ID turns on.** `app.config.ts` adds `react-native-fbsdk-next`'s config plugin only when the App ID is set, and the app then asks Meta for the **deferred app link** on its first launch: an install from an ad whose deep link is an Episode link (`https://{APP_URL host}/s/{slug}/e/{number}` or `headcanon://s/{slug}/e/{number}`) opens on that Episode instead of episode 1. The first launch waits at most 3 seconds for Meta. The SDK's native code is in every build, but without the App ID it's never configured or called.
- **Its limits.** Meta matches the install to the ad by the advertiser id, so the plugin turns on advertiser-id collection and automatic app events (which also count installs). On iOS that needs App Tracking Transparency granted in both the Facebook app and Headcanon, and v1 never asks for it, so deferred links will mostly work on Android. Declare the advertiser id and app events in App Store Connect's privacy details and Play's Data safety form once the App ID is set. Check the setup with Meta's App Ads Helper before running app ads.
- **The ad's deep link** is the Episode link itself. The landing page is also the right destination for web traffic: it plays the Free episode, and its button opens the store.

## Mobile builds (EAS)

### Config

- `mobile/app.config.ts` is the app config. It reads `IOS_BUNDLE_ID` and `ANDROID_PACKAGE` from the environment and falls back to `com.headcanon.app`.
- **Links:** with `EXPO_PUBLIC_LINK_HOST` set (to anything but `localhost`), it claims `https://{host}/s/*`: `applinks:{host}` in iOS's associated domains, and an `autoVerify` intent filter for the `/s/` path prefix on Android. The OS checks those claims against the backend's `/.well-known/apple-app-site-association` (`APPLE_TEAM_ID` + `IOS_BUNDLE_ID`) and `/.well-known/assetlinks.json` (`ANDROID_PACKAGE` + `ANDROID_SHA256_CERT_FINGERPRINTS`), so the backend's values must match the build's. The host must be the backend's final domain: a build only opens links for the host it was built with.
- **On the landing page,** the button on iPhones opens the store, unless an app link host is set (below): Safari won't open a link to the page's own domain in the app. Its Smart App Banner, which needs the numeric id in `APP_STORE_URL`, offers "Open" either way. On Android it's an `intent://` URL for the app's `headcanon` scheme that falls back to `PLAY_STORE_URL`. Desktops get a QR code of the link.
- **App link host (optional):** a second domain, such as `open.example.com`, that opens the app from the iPhone button. Add it as a custom domain of the same Laravel Cloud environment, set **`APP_LINK_CTA_HOST`** on the backend and **`EXPO_PUBLIC_LINK_CTA_HOST`** in the app to that host, and build the app again. The button then links to `https://{host}/s/{slug}/e/{n}`: iOS opens the app on that Episode when it's installed (the host serves the same `apple-app-site-association`, and the build claims `applinks:{host}`). Without the app, Safari loads that URL, and the backend sends it on to `APP_STORE_URL` (Android to `PLAY_STORE_URL`, a desktop to the landing page). The Pixel's Lead fires on the tap either way. The Android build claims the host in its intent filter too, so it must also serve `assetlinks.json`, which it does. Leave both empty to keep the store button.
- `mobile/app.json` stays as a near-empty file for one reason: EAS CLI can't edit `app.config.ts`, but `eas init` can write `extra.eas.projectId` (and `owner`) into `app.json`, and `app.config.ts` receives that as `config`. Commit `app.json` after `eas init`.
- Builds take their build numbers from EAS (`"appVersionSource": "remote"`), and production builds increment them (`"autoIncrement": true`). The marketing version is `version` in `app.config.ts`.

### Environment variables on EAS

EAS CLI evaluates `app.config.ts` with `EXPO_NO_DOTENV=1`, and `mobile/.env` is gitignored, so **EAS builds never see `mobile/.env`**. They use the project's EAS environment variables. Each build profile names its environment (`development`, `preview` or `production`). The wizard pushes `mobile/.env` to all three. To do it by hand:

```sh
cd mobile
eas env:push --environment production --path .env
eas env:push --environment preview --path .env
eas env:push --environment development --path .env
```

`EXPO_PUBLIC_*` variables become plain text, and the others become sensitive. Both are readable by builds. `eas credentials` and `eas submit` read the app config without the EAS variables. If you changed the ids from the default, export them first: `set -a; . ./.env; set +a`.

After the wizard, `mobile/.env` holds production values. To run the app against a local backend, put `EXPO_PUBLIC_API_URL=http://localhost:8000` in `mobile/.env.local`, which Expo reads over `.env`.

### Profiles (`mobile/eas.json`)

| Profile | What it builds | EAS environment |
| --- | --- | --- |
| `development` | A development client (`expo-dev-client`) for internal devices. It loads JavaScript from your Metro server, so it uses your local `.env`. | `development` |
| `preview` | A release build for internal testers. Android builds an installable `.apk`. | `preview` |
| `production` | Store builds (`.ipa`, `.aab`) with auto-incremented build numbers. | `production` |

`submit.production` sends Android builds to the **internal** track. Promote them in Play Console.

### First builds

```sh
npm install -g eas-cli        # or use npx eas-cli@latest
cd mobile
eas login
eas init                      # once; commit mobile/app.json

eas device:create             # register iPhones for internal builds
eas build --profile development --platform ios
eas build --profile preview --platform android

eas build --profile production --platform all
```

The first iOS build asks to set up credentials (distribution certificate and provisioning profile). Let EAS manage them, and sign in with your Apple Developer account when asked.

### Submit

```sh
eas submit --profile production --platform ios --latest       # to TestFlight
eas submit --profile production --platform android --latest   # internal track
```

- iOS: EAS asks for an App Store Connect API key, or creates one, and can store it for later submissions.
- Android: the first `.aab` must be uploaded by hand in Play Console (Test and release → Internal testing → Create new release). After that, `eas submit` works with the service account from [Google Play](#google-play) step 5.

### Push credentials

The backend sends every push through Expo's push service (`https://exp.host/--/api/v2/push/send`), and Expo passes it on to Apple (APNs) and Google (FCM). Expo holds the credentials for both, per EAS project. The app asks for an Expo push token with the EAS project id (`extra.eas.projectId`, which `eas init` writes to `mobile/app.json`), so push needs `eas init` done first. The wizard's stage 7 walks through all of this. By hand:

**iOS: an APNs key.** A paid Apple Developer account is needed.

- The easy way: on the first `eas build --platform ios`, answer yes to "Setup Push Notifications for your project" and let EAS generate an Apple Push Notifications service key.
- Or beforehand: `cd mobile && eas credentials -p ios` → production → Push Notifications → set up a push key (EAS can generate it).
- One APNs key serves every app in the team, and a new one doesn't change anyone's Expo push token.
- The `expo-notifications` config plugin adds the `aps-environment` entitlement, and EAS turns on the Push Notifications capability for the App ID when it builds.

**Android: Firebase (FCM V1).**

1. [Firebase console](https://console.firebase.google.com) → **Create a project** (Analytics isn't needed) → **Add app** → Android, with the package `ANDROID_PACKAGE`. Download `google-services.json`.
2. **Give it to the build.** `app.config.ts` reads its path from `GOOGLE_SERVICES_JSON` and passes it to the build as `android.googleServicesFile`. The file names this deployment's package, so it's gitignored: keep it at `mobile/google-services.json` and upload it to EAS as a **file** variable (EAS gives builds its path):

   ```sh
   cd mobile
   eas env:create --name GOOGLE_SERVICES_JSON --type file --value ./google-services.json \
     --visibility secret --environment production --environment preview --environment development --force
   ```

   For a local build (`expo prebuild` or `expo run:android`), put `GOOGLE_SERVICES_JSON=./google-services.json` in `mobile/.env.local`. Don't put it in `mobile/.env`: the wizard pushes that file to EAS as text, which would replace the file variable with a path that doesn't exist on the build server. Without the file, Android builds still run but get no push token.
3. **The FCM V1 key.** Firebase → Project settings → **Service accounts** → **Generate new private key** → Generate key. Keep the JSON out of git. Upload it with `eas credentials -p android` → production → **Google Service Account** → **Manage your Google Service Account Key for Push Notifications (FCM V1)** → **Set up a Google Service Account Key for Push Notifications (FCM V1)** → **Upload a new service account key**. Or upload it under expo.dev → your project → **Credentials** → Android → your application identifier → **FCM V1 service account key**. A reused key's Google principal needs the **Firebase Cloud Messaging API Admin** role.

**`EXPO_ACCESS_TOKEN`** (backend, optional) is needed only if you turn on **Enhanced security for push notifications** in the Expo project. Then every send must carry it as a Bearer token: create one under expo.dev → Account settings → Access tokens.

**What the backend does with Expo's answers.** A ticket that says `DeviceNotRegistered` forgets that device at once. The rest are checked against their receipts 15 minutes later by `CheckPushReceipts`, which forgets devices Apple or Google report unregistered (the app was uninstalled, or notifications were turned off). The app registers its token again on its next launch with permission. Other receipt errors are logged as "A push was not delivered.", with the error code: `InvalidCredentials` means a push key above needs uploading again, and `MismatchSenderId` means the FCM key and `google-services.json` come from different Firebase projects.

The exact menu labels are from Expo's docs (Nov 2026) and haven't been checked against expo.dev's current UI.

## Environment variables

Every variable in `backend/.env.example` and `mobile/.env.example`, and where its production value comes from.

### Backend (Laravel Cloud)

| Variable | Production value | Set by |
| --- | --- | --- |
| `APP_NAME` | `Headcanon` | wizard stage 1 |
| `APP_ENV` | `production` | wizard stage 1 |
| `APP_KEY` | generated by Cloud | injected by Laravel Cloud: don't set it |
| `APP_DEBUG` | `false` | wizard stage 1 |
| `APP_URL` | `https://{your domain}`, no trailing slash | wizard stage 1 |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER`, `BCRYPT_ROUNDS` | framework defaults | not set |
| `LOG_CHANNEL`, `LOG_STACK`, `LOG_DEPRECATIONS_CHANNEL`, `LOG_LEVEL` | Cloud's logging, which sends logs to its Logs page | injected by Laravel Cloud: don't set them |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | the attached Serverless Postgres | injected by Laravel Cloud (override only `DB_HOST`, for the pooler) |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` | wizard stage 1 |
| `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_PATH`, `SESSION_DOMAIN`, `BROADCAST_CONNECTION`, `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | framework defaults. v1 sends no mail. | not set |
| `FILESYSTEM_DISK` | `local` | not set, unless an Object Storage bucket is attached, which injects it |
| `CUT_UPLOADS_DISK`, `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK` | `local` and empty with one replica; the Object Storage disk once one is attached | not set, unless you scale out ([replicas](#app-cluster-workers-and-the-scheduler)) |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | the first Staff member | wizard stage 1 |
| `SUPPORT_EMAIL` | the address Viewers and rights holders write to, shown on `/support`, `/terms` and `/privacy` | wizard stage 1 |
| `APP_LINK_CTA_HOST` | optional: a second domain on the same environment, for the landing page's iPhone button ([Config](#config)) | wizard stage 1 |
| `BUNNY_STREAM_LIBRARY_ID`, `BUNNY_STREAM_API_KEY`, `BUNNY_STREAM_READONLY_API_KEY`, `BUNNY_STREAM_CDN_HOST`, `BUNNY_STREAM_TOKEN_KEY` | [Bunny Stream](#bunny-stream) | wizard stage 2 |
| `REVENUECAT_WEBHOOK_AUTH`, `REVENUECAT_SECRET_API_KEY`, `REVENUECAT_ENTITLEMENT_ID` | [RevenueCat](#revenuecat). The secret key is an API **V1** key (`sk_…`); the entitlement is `plus`. | wizard stage 3 |
| `IOS_BUNDLE_ID`, `ANDROID_PACKAGE` | the store ids, `com.headcanon.app` by default | wizard stage 3 |
| `APPLE_TEAM_ID`, `APP_STORE_URL` | [Apple](#apple) | wizard stage 4 |
| `APPLE_SIGN_IN_KEY_ID`, `APPLE_SIGN_IN_PRIVATE_KEY` | optional: the Sign in with Apple key that revokes a deleted account's sign-in ([Apple](#apple), step 9) | wizard stage 4 |
| `ANDROID_SHA256_CERT_FINGERPRINTS`, `PLAY_STORE_URL` | [Google Play](#google-play) | wizard stage 5 |
| `META_PIXEL_ID` | optional, [Meta](#meta) | wizard stage 6 |
| `EXPO_ACCESS_TOKEN` | optional, [push credentials](#push-credentials) | wizard stage 7 |

### Mobile (EAS environment variables)

| Variable | Production value | Set by |
| --- | --- | --- |
| `EXPO_PUBLIC_API_URL` | the backend's `APP_URL` | wizard stage 1 |
| `EXPO_PUBLIC_LINK_HOST` | the host part of `APP_URL` | wizard stage 1 |
| `EXPO_PUBLIC_LINK_CTA_HOST` | optional: the backend's `APP_LINK_CTA_HOST` ([Config](#config)) | wizard stage 1 |
| `IOS_BUNDLE_ID`, `ANDROID_PACKAGE` | the same store ids as the backend | wizard stage 3 |
| `EXPO_PUBLIC_REVENUECAT_IOS_KEY`, `EXPO_PUBLIC_REVENUECAT_ANDROID_KEY` | each RevenueCat app's public SDK key | wizard stage 3 |
| `EXPO_PUBLIC_FACEBOOK_APP_ID`, `EXPO_PUBLIC_FACEBOOK_CLIENT_TOKEN` | optional, [Meta](#meta) | wizard stage 6 |
| `GOOGLE_SERVICES_JSON` | a **file** variable: Firebase's `google-services.json` for `ANDROID_PACKAGE` ([push credentials](#push-credentials)) | wizard stage 7 (`eas env:create --type file`); empty in `mobile/.env` |

The wizard writes the others to `mobile/.env` and pushes them to EAS in stage 8. Empty values aren't pushed.

## Smoke test

Run it after the first production deploy, and again after the first store builds. Items marked with a ticket number depend on that ticket having landed.

Backend:

- [ ] `curl -I {APP_URL}/up` returns 200.
- [ ] Laravel Cloud → Deployments shows the build and deploy commands succeeding, with migrations run.
- [ ] Staff can sign in at `{APP_URL}/admin`.
- [ ] `curl -X POST {APP_URL}/api/v1/viewers -H 'Content-Type: application/json' -d '{"install_id":"'"$(uuidgen)"'","platform":"ios"}'` returns 201 with a `token`.
- [ ] Laravel Cloud → Logs shows `schedule:run` every minute and the queue worker running.

Video (02, 03):

- [ ] Uploading a Cut in the admin moves it from processing to ready by itself. That shows the queue worker and the Bunny webhook both work.
- [ ] A free Episode's playback URL plays, and the same URL with its token removed or changed returns 403.
- [ ] A Locked episode's playback answers 402 with the paywall for a Viewer without Plus.

Plus (05):

- [ ] RevenueCat → Webhooks → Send test event gets a 200.
- [ ] On a TestFlight build, with a sandbox account: swipe into episode 8, see one weekly price with "Cancel anytime · No coins", buy, and episode 8 plays right away.
- [ ] RevenueCat → the customer (the Viewer's UUID) shows `plus` active and the `paywall_series` attribute.
- [ ] Restore purchases on a second device brings Plus back, and Settings → Subscription shows the renewal date.
- [ ] Closing the paywall goes back to episode 7, paused at its Cliffhanger, with no other offer.
- [ ] The same on Android, from the internal track, with a licence-testing account.

Partners (11):

- [ ] Admin → Partners: add a Partner with a revenue share, then pick it on a Series' form. Partners then shows it makes 1 Series.
- [ ] Admin → Partner revenue leaves the sandbox purchases above out. After the first real purchase, it shows one subscription started for the Series whose paywall sold it, and both CSV downloads open in a spreadsheet.

Links and Meta (08):

- [ ] `{APP_URL}/.well-known/apple-app-site-association` lists `{APPLE_TEAM_ID}.{IOS_BUNDLE_ID}` for `/s/*`.
- [ ] `{APP_URL}/.well-known/assetlinks.json` lists `ANDROID_PACKAGE` and every fingerprint.
- [ ] `{APP_URL}/s/{slug}/e/1` on a phone plays to the Cliffhanger and shows the Continue watching card. On Android its button opens the installed app on that Episode, or the Play Store without it. On an iPhone it opens the App Store, and Safari's banner offers "Open" when the app is installed.
- [ ] The same page in Firefox on a desktop (which plays it with hls.js, so it needs Bunny's CORS headers) plays to the Cliffhanger and shows a QR code that opens the Episode on a phone.
- [ ] `{APP_URL}/s/{slug}/e/8` shows the poster and the card, and the page source has no `b-cdn.net` URL.
- [ ] Tapping an Episode link in Notes (iOS) or Messages (Android) with the app installed opens the app on that Episode. Android: `adb shell pm get-app-links {ANDROID_PACKAGE}` shows the host `verified`.
- [ ] With `META_PIXEL_ID` set, Events Manager → Test events shows PageView, ViewContent and Lead.
- [ ] With the Facebook App ID set, a test deferred link to an Episode link (Meta's App Ads Helper offers one; not checked against its current UI) makes a fresh install of an Android build open on that Episode.

Push, account and reports (09, 10):

- [ ] On a TestFlight build and an internal Android build: set a Reminder on a Coming soon Series. The primer sheet appears first, and the system prompt only after "Turn on notifications".
- [ ] Switch that Series to Live in the admin. The push "{Series} is Live" arrives within a minute, and tapping it opens the Series page, from a cold start too.
- [ ] Give a Vote a "Resolved by" Episode whose Drop is a few minutes away, and vote in it from the app. Once the Episode drops, "Your ending dropped" arrives within a minute or two (the Scheduler and the worker are both working), and tapping it opens For You on that Episode.
- [ ] After uninstalling the app from one test phone and sending another push, Logs show no "A push was not delivered." with `InvalidCredentials` or `MismatchSenderId`.
- [ ] Sign in with Apple links the Viewer, and Plus follows to a second device.
- [ ] Plus bought on a phone before signing in stays after signing in there with an Apple ID already used on another phone (the app syncs the purchase to the signed-in Viewer, and RevenueCat sends a `TRANSFER`).
- [ ] Delete account works and warns that the store subscription must be cancelled separately.
- [ ] A report from the app shows up in the admin's queue, and Take Episode down makes it 404 in the app and on the web.
- [ ] `{APP_URL}/terms`, `/privacy` and `/support` load on a phone, and `/support` shows `SUPPORT_EMAIL`.
