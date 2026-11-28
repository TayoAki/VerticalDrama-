# 01: Walking skeleton: an anonymous Viewer exists on first launch

**What to build:** Both apps scaffolded and talking to each other. A fresh install of the mobile app registers an anonymous Viewer with the backend, stores the token securely and shows the two tabs (For You, Discover) with placeholder content. Staff can sign in to the empty Filament admin. CI runs both apps' checks.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] `backend/`: Laravel 13 + Pest + Sanctum + Filament 5 (admin panel at `/admin`, Staff = `users`), Postgres config for production, SQLite in-memory for tests, Pint, `.env.example` listing every env var named in the spec with where each comes from
- [ ] `POST /api/v1/viewers`, `GET /api/v1/me` and `PATCH /api/v1/me` work per the API contract (idempotent per install_id), with Pest tests at the HTTP seam
- [ ] `mobile/`: Expo SDK 58 + Expo Router + TypeScript strict + jest-expo + React Native Testing Library + ESLint; provider tree with `api`, `storage` (and empty seams for `purchases`, `player`, `push`, `links`), SDK-style API client with types mirroring the contract
- [ ] First launch registers the Viewer and persists the token; later launches reuse it; a 401 triggers re-registration (screen test with fakes)
- [ ] GitHub Actions workflow: backend (pint --test, pest) and mobile (typecheck, lint, test), each filtered by path
- [ ] Root README explains how to run each app locally
