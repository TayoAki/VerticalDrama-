# Implementer brief (applies to every ticket)

You are the implementer for one ticket of the Headcanon v1 spec, working in your own git worktree on your own branch.

## Read first
`CLAUDE.md`, `GLOSSARY.md`, `CODING_STANDARDS.md`, `docs/adr/*`, `.scratch/headcanon/spec.md`, your ticket in `.scratch/headcanon/issues/`, and the **Comments of every ticket already marked done** (they record conventions and gotchas, especially ticket 01's: how to add an endpoint, a provider and a screen test). For Bunny or Laravel Cloud work, read `.scratch/headcanon/notes/vendor-research.md`. For UI, read your flows in `docs/flows.md` and copy the patterns noted there.

## Process
1. Check that your HEAD descends from the integration branch: `git merge-base --is-ancestor claude/optimistic-curie-b7j1n9 HEAD`. If it doesn't, run `git reset --hard claude/optimistic-curie-b7j1n9`.
2. Install dependencies in your worktree: `cd backend && COMPOSER_ALLOW_SUPERUSER=1 composer install`, then `cp .env.example .env && php artisan key:generate`, then `cd ../mobile && npm ci`.
3. Build test-first. Call the Skill tool with `tdd`, or read `.claude/skills/tdd/SKILL.md`. The seams are already agreed with the user (spec → Testing seams), so don't ask again. Work one vertical slice at a time, red → green. Tests go only at the agreed seams, and only system boundaries are faked.
4. Every check in CLAUDE.md must pass. Report the real counts.
5. Update your ticket file: tick the criteria you met, set `**Status:** done`, and append a `## Comments` section with deviations and notes for later tickets.
6. Commit on your branch, ending every commit message with these two lines exactly:
   Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>
   Claude-Session: https://claude.ai/code/session_01A2CEMTRT9QBhKc8orMxBNn
   Never put a model name in code or committed files. Do NOT push, and don't create other branches.
7. Before reporting, merge `claude/optimistic-curie-b7j1n9` into your branch (other tickets may have landed), resolve any conflicts so both sides' behaviour survives, re-run every check, and commit.

## Environment
PHP 8.3, Composer (use `COMPOSER_ALLOW_SUPERUSER=1`), Node 22. Postgres 16 runs in Docker if you want to cross-check migrations, but tests run on SQLite in-memory. There is no Xcode or emulator: mobile checks are typecheck, lint and jest. Vendor docs are reachable over HTTPS.

## Stay in scope
Only build what your ticket asks for, plus shared plumbing it truly needs. Other tickets run in parallel, so keep edits to shared files (`routes/api.php`, `src/api/*`, `test/fakes.ts`, `AppProviders`, seeders) additive and small to keep merges clean.

## Report back (under 300 words)
Your branch name, final commit SHA, what you built, check results with counts, deviations, and anything later tickets must know.
