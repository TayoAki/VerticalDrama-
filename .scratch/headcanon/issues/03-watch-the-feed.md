# 03: Watch: cold open into episode 1 and swipe through the feed

**What to build:** Opening the app plays episode 1 (or the Resume point) full-screen right away, with a one-time swipe-up hint. Viewers swipe between Episodes, playback auto-advances with a cancellable 3-second countdown, the overlay shows Series title, "EP n of N", World and Trope, and progress is saved so the app reopens at the Resume point. A Locked item in the feed shows a placeholder "locked" state (the paywall arrives in 05).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] `GET /feed`, `POST /episodes/{id}/playback` (signed URL or 402 with Paywall payload), `PUT /episodes/{id}/progress` per contract; tests cover free, locked, unavailable, resume point and default Series
- [ ] Mobile `player` boundary (expo-video adapter + fake) and the For You vertical pager: one active player, prefetch of the next playback URL, auto-advance countdown, swipe hint shown once (persisted), progress reporting
- [ ] Screen tests: cold open plays episode 1; swiping advances; end of Episode auto-advances unless cancelled; reopen starts at Resume point; reaching a Locked item doesn't play
