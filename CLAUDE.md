# Headcanon

A vertical short-drama app for fan fiction. `backend/` is Laravel 13: API, Filament admin CMS and web landing pages, deployed on Laravel Cloud with `backend/` as the root directory. `mobile/` is Expo SDK 58 / React Native. Video is Bunny Stream and subscriptions are RevenueCat.

Read before changing code:
- `GLOSSARY.md`: domain language. Use its terms in code, tests and tickets.
- `CODING_STANDARDS.md`: how code is written and tested here.
- `docs/adr/`: decisions not to reverse casually (one price and no coins, RevenueCat as source of truth, anonymous Viewers).
- `.scratch/headcanon/spec.md`: the v1 spec and API contract. Tickets are in `.scratch/headcanon/issues/`.
- `docs/flows.md`: the 23 user flows, with Mobbin references for each screen.

Checks:
- Backend: `cd backend && composer test && vendor/bin/pint --test`
- Mobile: `cd mobile && npm run typecheck && npm run lint && npm test`

## Agent skills

The engineering skills from mattpocock/skills are vendored in `.claude/skills/`. The main flow is `/to-spec` → `/to-tickets` → `/implement` or `/implement-spec` (which drive `/tdd`) → `/code-review`.

### Issue tracker

Local markdown under `.scratch/<feature>/` (spec in `spec.md`, one ticket per file in `issues/`). See `docs/agents/issue-tracker.md`.

### Domain docs

Single-context: `GLOSSARY.md` and `docs/adr/` at the repo root. See `docs/agents/domain.md`.
