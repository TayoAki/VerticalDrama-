# 12: Deploy config and the setup wizard

**What to build:** Everything a human needs to go live: Laravel Cloud deploy settings for `backend/`, EAS build and submit profiles for `mobile/`, and an interactive setup wizard (Matt Pocock's `wizard` skill) that walks through Laravel Cloud, Bunny Stream, RevenueCat, Apple, Google Play, Meta and Expo, writing values into `.env` files and GitHub secrets.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] `mobile/eas.json` (development, preview, production) and `app.config.ts` reading env; bundle ids configurable
- [ ] `scripts/setup-wizard.sh` built from the wizard template, one stage per service, every env var from both `.env.example` files captured
- [ ] `docs/deploy.md`: Laravel Cloud app settings (root directory or build commands, Postgres, queue worker, scheduler, env), Bunny library settings (token auth on, webhook URL), RevenueCat entitlement/offering/product ids
- [ ] `bash -n` passes; README links the wizard
