# 01: Walking skeleton: an anonymous Viewer exists on first launch

**What to build:** Both apps scaffolded and talking to each other. A fresh install of the mobile app registers an anonymous Viewer with the backend, stores the token securely and shows the two tabs (For You, Discover) with placeholder content. Staff can sign in to the empty Filament admin. CI runs both apps' checks.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] `backend/`: Laravel 13 + Pest + Sanctum + Filament 5 (admin panel at `/admin`, Staff = `users`), Postgres config for production, SQLite in-memory for tests, Pint, `.env.example` listing every env var named in the spec with where each comes from
- [x] `POST /api/v1/viewers`, `GET /api/v1/me` and `PATCH /api/v1/me` work per the API contract (idempotent per install_id), with Pest tests at the HTTP seam
- [x] `mobile/`: Expo SDK 58 + Expo Router + TypeScript strict + jest-expo + React Native Testing Library + ESLint; provider tree with `api`, `storage` (and empty seams for `purchases`, `player`, `push`, `links`), SDK-style API client with types mirroring the contract
- [x] First launch registers the Viewer and persists the token; later launches reuse it; a 401 triggers re-registration (screen test with fakes)
- [x] GitHub Actions workflow: backend (pint --test, pest) and mobile (typecheck, lint, test), each filtered by path
- [x] Root README explains how to run each app locally

## Comments

### Done, and how it was checked

- Backend: 23 Pest tests (registration, idempotency, validation, `/me` auth, Staff are not Viewers, Plus expiry with a frozen clock, `signed_in`, `PATCH /me` validation, Staff sign-in to `/admin`). The validation, Staff-guard, Plus-expiry and 401-retry tests were also mutation-checked: each fails when its rule is removed. The suite and `migrate:fresh --seed` were also run once against a real Postgres 16, and the README's quick start was followed against `php artisan serve` with curl.
- Mobile: 7 screen tests (first launch, relaunch, revoked token → re-register, offline relaunch, offline first launch → Try again, tabs). `npx expo export --platform ios` bundles, `expo-doctor` passes 20/20, and `npm ci` from the lockfile works. The real `createApiClient` was run once against the local backend (register twice, getMe, updateMe, 401, 422).
- CI has not run on GitHub yet (nothing is pushed). It uses `actions/checkout@v5`, `actions/setup-node@v5`, `shivammathur/setup-php@v2`, `dorny/paths-filter@v3` and `actions/cache@v4`.

### Deviations and decisions

- `POST /viewers` validates `install_id` as a UUID and `platform` as `ios|android`. `platform` is not stored, because the `viewers` schema has no column for it.
- A repeat registration also answers `201` (the contract only lists 201). It does not revoke earlier tokens, because after Sign in with Apple one Viewer can be signed in on several devices.
- `personal_access_tokens.tokenable` is a **uuid** morph (`uuidMorphs`), because Viewers have uuid keys. SQLite would not have caught a bigint column here; Postgres does.
- The API authenticates Viewers only: the `sanctum` guard uses a `viewers` provider and `config/sanctum.php` has `'guard' => []`, so a Staff admin session never counts. Staff (`User`) have no `HasApiTokens`.
- "Has Plus" is defined once, as `Viewer::hasPlus()` (`plus_expires_at` is in the future). It sits on the model because it only reads a mirrored column. `EpisodeAccess` (02) and Plus (05) should call it rather than re-derive it. Move it to `app/Domain/Plus/` if 05 gives it more inputs.
- `App\Domain\Catalogue\CutKind` (`anime`|`real`) is the enum for `preferred_cut`. Use it for `cuts.kind` in 02.
- Timestamps use Laravel's default JSON format, e.g. `2026-12-08T12:00:00.000000Z`.
- Mobile routes live in `mobile/app/`, as this ticket says. SDK 58's default is `src/app/`; Expo Router falls back to `app/` because `src/app/` doesn't exist, so don't create one.
- The tabs use `expo-router/js-tabs`. In SDK 58, `Tabs` from `expo-router` is deprecated.
- On a relaunch the app renders straight away with the saved token. `GET /me` runs behind it, which fills `useSession().viewer` and is how a revoked token is caught at launch. Only the first launch waits for the network; if that fails it shows "Can't reach Headcanon" with "Try again".
- Re-registration is not single-flight. If two calls get a 401 at the same moment, both re-register: the same Viewer gets two tokens, which is harmless. Make it single-flight, with a test, when concurrent authenticated calls first appear (03: the feed plus `/me`).
- `react-dom` is pinned to `19.3.0` to match `react`; expo-router pulls it in as an optional peer, and npm otherwise resolves 19.3.1 and fails.
- jest-expo has no `ExpoCrypto` mock, so `mobile/test/setup.ts` mocks `expo-crypto`'s `randomUUID` with Node's `crypto`.
- `typedRoutes` is off, because its generated types exist only after `expo start`, and typecheck would then differ between a laptop and CI.
- Removed scaffold files that don't apply: the Laravel skeleton's `AGENTS.md`/`CLAUDE.md` (Laravel Boost setup instructions), `.github/`, `CHANGELOG.md`, `README.md` and `.styleci.yml`, and the Expo template's `AGENTS.md`, `LICENSE`, `.claude/`, `App.tsx` and `index.ts`.
- Filament's published assets (`public/{js,css,fonts}/filament`) are gitignored. `php artisan filament:upgrade` regenerates them on every `composer install`.
- Not done here: `/` still serves Laravel's welcome page (08 owns the web); there are no bundle ids or `app.config.ts` (12); the tab bar has labels but no icons; `backend/package.json` (Vite/Tailwind for the welcome page) is left as it came, so 12 should decide whether the Laravel Cloud build runs npm.

### For later tickets

- **Backend endpoint:** add the route to the `v1` group in `routes/api.php`, inside the `auth:sanctum` group if a Viewer must be signed in. Add a Form Request in `app/Http/Requests/Api/V1/`, an action in `app/Domain/<Area>/`, a Resource in `app/Http/Resources/V1/` and a controller in `app/Http/Controllers/Api/V1/` that takes `#[CurrentUser('sanctum')] Viewer $viewer`. Controllers put Resources under the contract's keys, as in `response()->json(['viewer' => ViewerResource::make($viewer)])`, so nothing is wrapped in `data`.
- **Backend tests:** put them in `tests/Feature/Api/V1/` (and `tests/Feature/Admin/` for Filament). `RefreshDatabase` is on for every Feature test. `actingAsViewer(?Viewer)` in `tests/Pest.php` signs in as a Viewer. `ViewerFactory` has `plusUntil($expiresAt, $willRenew)` and `signedInWithApple()`. Freeze the clock with `$this->travelTo(...)`.
- **Config:** read `env()` only in config files. Project settings go in `config/headcanon.php` (it holds `admin.*` now); vendor credentials go in `config/services.php`. Every new variable goes in `backend/.env.example` with a comment on where its value comes from.
- **Deleting a Viewer (10):** `install_id` stays unique on soft-deleted rows, and `firstOrCreate` ignores trashed rows. `DELETE /me` must therefore anonymise `install_id` (and `apple_sub`), or that install can never register again.
- **Mobile endpoint:** its shape is already in `src/api/types.ts`. Add a function to `createApiClient` in `src/api/client.ts` (authenticated endpoints take `token` first), add one bound line in `src/session/viewer-api.ts`, and add a `jest.fn` to `createFakeApi` in `test/fakes.ts`. Screens call `useViewerApi().getMe()` and never `fetch` or `useApi()`.
- **Mobile boundary:** the interface lives in `src/boundaries/<name>.ts` and is already a key of `Boundaries` in `AppProviders.tsx`, with a hook (`usePurchases`, `usePlayer`, `usePush`, `useLinks`). These hooks throw until an adapter exists. Write the real adapter and default to it in `AppProviders`, write a fake (in `test/` if it needs `jest`), and pass it in tests as `renderApp({ purchases: fakePurchases })`. Storage keys are a union in `src/boundaries/storage.ts`, so add new keys there.
- **Screen test:** `await renderApp({ api, storage, initialUrl: '/discover' })` from `test/render.tsx` renders the real `app/` routes inside `Root` with fakes. Fakes left out are fresh, and passing the same `api` and `storage` again simulates a relaunch. Query by role and visible text, and use `const user = userEvent.setup(); await user.press(...)`. In RNTL 14, `render`, `unmount` and `press` are all async, so await them. On iOS (Jest's default platform) tab buttons have role `button`, so query them by name.
- **Theme:** colours are in `src/theme.ts` (`colors.accent` = `#F2C14E`, on a black `colors.background`). `src/components/PlaceholderScreen.tsx` goes once both tabs are real screens.
