# 12: Deploy config and the setup wizard

**What to build:** Everything a human needs to go live: Laravel Cloud deploy settings for `backend/`, EAS build and submit profiles for `mobile/`, and an interactive setup wizard (Matt Pocock's `wizard` skill) that walks through Laravel Cloud, Bunny Stream, RevenueCat, Apple, Google Play, Meta and Expo, writing values into `.env` files and GitHub secrets.

**Blocked by:** 01

**Status:** done

- [x] `mobile/eas.json` (development, preview, production) and `app.config.ts` reading env; bundle ids configurable
- [x] `scripts/setup-wizard.sh` built from the wizard template, one stage per service, every env var from both `.env.example` files captured
- [x] `docs/deploy.md`: Laravel Cloud app settings (root directory or build commands, Postgres, queue worker, scheduler, env), Bunny library settings (token auth on, webhook URL), RevenueCat entitlement/offering/product ids
- [x] `bash -n` passes; README links the wizard

## Comments

### Done, and how it was checked

- `scripts/setup-wizard.sh` has 8 stages: Laravel Cloud, Bunny Stream, RevenueCat, Apple, Google Play, Meta, Expo/EAS, then writing the environment. The library above the STAGES marker is byte-identical to `.claude/skills/wizard/template.sh` (checked with `diff`). `bash -n` passes. `shellcheck` 0.11 reports nothing in the stages section. The library section has the template's own SC1087 (`$e[Enter…`, where `$e` is a scalar followed by a literal bracket) and SC2329 (`set_secret` and `set_var` are unused), and the template reports the same.
- The wizard was also run three times in a scratch copy of the repo, with piped answers and stubbed `eas` and browser openers. Run 1 was a fresh run with quoted and odd input. Run 2 pressed Enter everywhere and left both files byte-identical. Run 3 ran from `/`, over an existing `mobile/.env` copied from `.env.example`, and kept its comments. All three wrote the expected files, pushed only non-empty values to EAS, and listed skipped steps.
- Every Headcanon variable in both `.env.example` files is written by some stage. Each variable the wizard doesn't write is injected by Laravel Cloud (`APP_KEY`, `DB_*`, `LOG_*`) or keeps its framework default, and `docs/deploy.md` → Environment variables lists every one with its source. Custom variables override Laravel Cloud's injected ones, so writing those would break the database and logging.
- `mobile/app.config.ts`: `npx expo config` resolves the same config as the old `app.json`, plus the store ids. `IOS_BUNDLE_ID` and `ANDROID_PACKAGE` work from the shell and from `mobile/.env`. Empty values fall back to `com.headcanon.app`. With `EXPO_NO_DOTENV=1`, which EAS CLI uses, `.env` is ignored. `@expo/config`'s `modifyConfigAsync` (what `eas init` calls) writes `extra.eas.projectId` and `owner` into the stub `app.json` and returns success, and the evaluated config contains them. `npx expo export --platform ios` and `expo prebuild --platform android` both work.
- `mobile/eas.json` was validated with `@expo/eas-json`: all three build profiles for both platforms, and the submit profile. `cli.version >= 16.0.0` was checked to support `environment` in profiles and `eas env:push`.
- The backend build command was run locally: `npm ci`, `npm run build` and `php artisan optimize` all work, and optimize also caches Blade icons and Filament.
- Checks: backend 23 Pest tests (69 assertions) and Pint pass. Mobile typecheck, lint and 7 jest tests pass, and expo-doctor passes 20/20.

### Deviations and decisions

- **Build command**: `composer install --no-dev --optimize-autoloader && npm ci --no-audit && npm run build && php artisan optimize`. `php artisan optimize` is Laravel Cloud's own recommendation for builds. `backend/package-lock.json` is now committed, because `npm ci` needs one.
- **`mobile/app.json` stays as `{ "expo": {} }`.** EAS CLI can't write to `app.config.ts`, but `eas init` can write the project id into `app.json`, which reaches `app.config.ts` as `config`. So the project id needs no environment variable or manual edit, and every `eas` command finds it.
- **EAS builds use EAS environment variables, not `mobile/.env`.** The wizard writes `mobile/.env` and then runs `eas env:push` for production, preview and development. Profiles select their environment with `environment`.
- **Added `expo-dev-client` (~58.0.22)**, which the development profile needs. Without it, `eas build --non-interactive` fails.
- **`ios.config.usesNonExemptEncryption: false`**, so App Store Connect doesn't ask about export compliance on every build. The app only uses HTTPS and the keychain.
- **The wizard's backend file is `backend/.env.laravel-cloud`** (now gitignored), not `.env.production`: Laravel loads `.env.{APP_ENV}` automatically, so `--env=production` on a laptop would read production secrets.
- **The store ids are asked in the RevenueCat stage**, because the RevenueCat apps need them. The Apple and Google stages reuse them.
- **The wizard refuses typed values that contain a single quote.** The library's `write_env` escapes `'` the way a shell does (`'\''`), and phpdotenv and Expo's dotenv can't read that back. I left the library unchanged.
- **No GitHub secrets**: `.github/workflows/ci.yml` reads none.
- Some dashboard paths aren't verified, and the wizard and docs say so where they appear: where Bunny's webhook field and token key live, Meta's labels, App Store Connect's Monetization and Features menus, Play's App integrity location, and whether Laravel Cloud offers a Node version for Laravel apps.
- Pre-existing and not fixed: `expo prebuild` warns that `userInterfaceStyle` on Android needs `expo-system-ui`.

### For later tickets

- **Every new variable** goes in its `.env.example`, in a wizard stage (`write_env` for Laravel Cloud, `write_mobile_env` for the app) and in `docs/deploy.md` → Environment variables.
- **02**: Laravel Cloud disks are ephemeral and per replica. Uploads to a local temporary disk only work while the web request and the queue worker share the one replica. `docs/deploy.md` says to keep one replica, or to attach Object Storage. Production creates Staff with `db:seed --class=StaffSeeder --force` only, so say there whether the slate seeder should run in production.
- **05**: decide whether the RevenueCat secret key is v1 (`GET /v1/subscribers/{id}`) or v2 (which needs a project id variable too), and record it in `docs/deploy.md` → RevenueCat. The ids are `plus`, App Store `headcanon_plus_weekly`, Play `headcanon_plus_weekly:weekly` and offering `default` with package `$rc_weekly`. Play allows the subscription only after a build with `react-native-purchases`, which adds the billing permission, has been uploaded.
- **08**: add `associatedDomains` to the `ios` object and `intentFilters` to the `android` object in `mobile/app.config.ts`. Read the host from `process.env.EXPO_PUBLIC_LINK_HOST`, which is in `mobile/.env` and on EAS. Adding `hls.js` with npm updates `backend/package-lock.json`. If it conflicts, regenerate it with `npm install`.
- **09**: fill in `docs/deploy.md` → Push credentials (FCM V1, any `google-services.json`). The scheduler is on, and with more than one replica, tasks need `onOneServer()`.
- **10**: add `usesAppleSignIn: true` to `ios` in `app.config.ts` along with the `expo-apple-authentication` plugin. The wizard and `docs/deploy.md` already turn on the Sign in with Apple capability for the App ID.
