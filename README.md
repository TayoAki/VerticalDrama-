# Headcanon

Headcanon is a vertical short-drama app for fan fiction: new stories with characters fans already love, told in 45–90 second episodes that end on a cliffhanger. The app opens straight into episode 1, viewers swipe through episodes and switch between an Anime and a Real cut, and fans vote on what happens next. Episodes 1–7 of every series are free, and Headcanon Plus ($8.99/week, no coins) unlocks the rest. Shorts and Meta ads link to a web page that plays the episode up to the cliffhanger, then hands the viewer to the app.

## Repository layout

| Path | What it is |
| --- | --- |
| `backend/` | Laravel 13 (PHP 8.3): the mobile API under `/api/v1`, the Filament admin CMS at `/admin` and, later, the web landing pages. Deployed on Laravel Cloud with `backend/` as the app's root directory. |
| `mobile/` | Expo SDK 58 / React Native app in TypeScript, using Expo Router. Built and submitted with EAS (`mobile/eas.json`). |
| `.github/workflows/ci.yml` | CI: backend checks when `backend/` changes, mobile checks when `mobile/` changes. |
| `scripts/setup-wizard.sh`, `docs/deploy.md` | The go-live setup wizard and the deploy runbook it follows. |
| `GLOSSARY.md`, `CODING_STANDARDS.md`, `docs/adr/` | Domain language, how code is written and tested, and decisions not to reverse casually. |
| `docs/flows.md` | The 23 user flows, with Mobbin references for each screen. |
| `.scratch/headcanon/` | The v1 spec (`spec.md`, including the API contract) and one ticket per file in `issues/`. |

## Running the backend

You need PHP 8.3 (with the `pdo_pgsql`, `pdo_sqlite` and `intl` extensions), Composer, and Postgres.

```sh
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env`: point the `DB_*` values at your Postgres database, and choose an `ADMIN_EMAIL` and `ADMIN_PASSWORD`. For a quick start without Postgres, set `DB_CONNECTION=sqlite`, delete the other `DB_*` lines (SQLite reads `DB_DATABASE` as a file path) and run `touch database/database.sqlite`. Then:

```sh
php artisan migrate --seed   # the first Staff member from ADMIN_*, and the playbook's Series
php artisan storage:link     # serves uploaded posters from /storage
php artisan serve            # http://localhost:8000
php artisan queue:work       # in another terminal: streams Cut uploads to Bunny
```

The seeded Series (Miss Malfoid and five Coming soon Series) can be seeded again on their own with `php artisan db:seed --class=CatalogueSeeder`; it updates them rather than adding copies. Their Cuts use placeholder Bunny video IDs, so paste real ones in the admin before playing them.

Staff sign in at http://localhost:8000/admin. The API lives under http://localhost:8000/api/v1. Every environment variable is listed, with where its value comes from, in `backend/.env.example`.

Checks (they also run in CI; tests use SQLite in memory, so they need no database or `.env`):

```sh
composer test
vendor/bin/pint --test
```

## Running the mobile app

You need Node 22 and npm. To open the app, use Expo Go or a development build on a phone, or a simulator.

```sh
cd mobile
npm install
cp .env.example .env   # EXPO_PUBLIC_API_URL must reach the backend
npx expo start
```

On a physical phone, set `EXPO_PUBLIC_API_URL` to your computer's LAN address (for example `http://192.168.1.20:8000`) and start the backend with `php artisan serve --host=0.0.0.0`. Every variable is described in `mobile/.env.example`. Once the setup wizard has filled `mobile/.env` with production values, put local overrides such as `EXPO_PUBLIC_API_URL` in `mobile/.env.local` instead: Expo reads it over `.env`.

Checks (they also run in CI):

```sh
npm run typecheck
npm run lint
npm test
```

## Deploying

The backend runs on Laravel Cloud, with `backend/` as the app's root directory. The app is built and submitted with EAS. To go live, run the setup wizard from the repository root:

```sh
scripts/setup-wizard.sh
```

It walks you through Laravel Cloud, Bunny Stream, RevenueCat, Apple, Google Play, Meta and Expo in order. It opens each dashboard, says what to click and copy, and saves what you paste: Laravel Cloud's variables to `backend/.env.laravel-cloud`, ready to paste, and the app's to `mobile/.env`, which it pushes to EAS. Both files are gitignored. Re-run it any time: it keeps your earlier answers. [`docs/deploy.md`](docs/deploy.md) is the runbook behind it: every setting and why, the EAS build and submit commands, and a smoke-test checklist.

## Before you change code

Read [`CLAUDE.md`](CLAUDE.md) first: it lists what to read (glossary, coding standards, ADRs, the [spec](.scratch/headcanon/spec.md) and its tickets) and the checks each app must pass.
