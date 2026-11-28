# Coding standards

Read `GLOSSARY.md` first. Name things with its terms: `Viewer`, not `User`, for app users; `Cut`, not `Version`; `Ballot`, not `Response`.

## Both codebases

- **Tests go at agreed seams only** (see "Testing seams" in `.scratch/headcanon/spec.md`). Test behaviour through the seam's public interface. Don't test private methods, and don't verify through a side channel (for example, querying the database when the API can answer).
- **Mock only at system boundaries.** Bunny Stream, RevenueCat, Expo push, Apple identity tokens, the clock and the video player are boundaries. Each one sits behind an adapter with a fake used in tests. Never mock our own modules.
- **No speculative generality.** Build what a ticket asks for. A seam exists only where something actually varies across it: a real adapter and a fake count as two.
- **Secrets come from the environment only.** Every new variable goes into `.env.example` (backend) or `mobile/.env.example` with a comment saying where its value comes from.
- **Money copy says one price.** No UI mentions coins, per-episode prices or surprise discounts (ADR 0004).

## Backend (Laravel, `backend/`)

- PHP 8.3+, Laravel 13, strict types (`declare(strict_types=1);`) in every file we write.
- **Domain rules live in small action or service classes** under `app/Domain/<Area>/`, not in controllers, models or Filament resources. Controllers validate input (Form Requests), call one domain class and return an API Resource. Filament resources call the same domain classes.
- **Episode access is decided in exactly one place**, the `EpisodeAccess` domain class. Playback, the web landing page, Ballots and the feed all ask it.
- **API responses** use Laravel API Resources with the field names in the spec's API contract (snake_case JSON). Routes are versioned under `/api/v1`.
- **External services** live in `app/Integrations/<Vendor>/`. Each is an interface plus an HTTP implementation and a `Fake…` used in tests, bound in a service provider.
- **Tests**: Pest feature tests against the HTTP API (and Filament/Livewire where a ticket targets the CMS). They run on SQLite in-memory, so write migrations that work on both SQLite and Postgres.
- Format with Laravel Pint (default preset). `composer test` and `vendor/bin/pint --test` must pass.

## Mobile (Expo, `mobile/`)

- TypeScript in strict mode, Expo Router, function components and hooks.
- **The API client is SDK-style:** one typed function per endpoint in `src/api/`, with types in `src/api/types.ts` that mirror the spec's API contract. Screens never call `fetch` directly.
- **Boundaries sit behind providers:** the API client, purchases (RevenueCat), the player, push and secure storage are each injected through a React context, so tests swap in fakes.
- **Tests** use jest-expo and React Native Testing Library at screen level: render a screen with fake adapters, interact the way a person would, and assert on what's on screen. Query by role and visible text, never by test IDs, unless no accessible query exists.
- `npm run typecheck`, `npm run lint` and `npm test` must pass.
