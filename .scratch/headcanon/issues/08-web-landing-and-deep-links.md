# 08: Web to app: landing page, universal links and deferred deep link

**What to build:** `/s/{slug}/e/{number}` plays a Free episode on mobile web (hls.js), stops at the Cliffhanger and shows the "Continue watching" card that opens the app or the store; Locked episodes show the poster and card; desktop shows a QR code; Meta Pixel when configured. The app opens Headcanon links straight onto that Episode, and after a fresh install from Meta the first launch opens the same Episode via the deferred app link.

**Blocked by:** 03

**Status:** ready-for-agent

- [ ] Blade landing page using `EpisodeAccess` (never exposes a playback URL for a Locked episode), Open Graph tags, fan-fiction notice, store fallbacks from env
- [ ] `/.well-known/apple-app-site-association` and `/.well-known/assetlinks.json` from env
- [ ] HTTP tests: free page includes signed URL and cliffhanger time; locked page has no URL; well-known files match env; pixel only when configured
- [ ] Mobile: `links` boundary (Expo Linking + Meta deferred link adapter behind `EXPO_PUBLIC_FACEBOOK_APP_ID`), route `s/[slug]/e/[number]` opens the feed at that Episode; first-launch deferred link overrides cold open; `app.config.ts` associated domains / intent filters
- [ ] Screen tests: deep link opens the right Episode; deferred link on first launch; none → episode 1
